<?php

namespace App\DashCortes\Http\Controllers;

use App\DashCortes\Models\AgendamentoModel;
use App\DashCortes\Models\Cobranca;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Services\CobrancaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CobrancaController extends Controller
{
    public function pagar(Request $request, LojaModel $loja, AgendamentoModel $agendamento, CobrancaService $service)
    {
        abort_unless($agendamento->user_id === $request->user()->id, 404);
        $dados = $this->validarPagador($request);
        $charge = $service->agendamento($agendamento, $dados['metodo']);

        return $this->emitir($request, $service, $charge, $dados);
    }

    public function mensalidade(Request $request, LojaModel $loja, CobrancaService $service)
    {
        $dados = $this->validarPagador($request);
        $charge = $service->mensalidade($loja, $dados['metodo']);

        return $this->emitir($request, $service, $charge, $dados);
    }

    public function show(Request $request, LojaModel $loja, Cobranca $cobranca)
    {
        abort_unless($cobranca->user_id === $request->user()->id || Gate::allows('dashcortes.gerenciar-loja', $cobranca->loja), 404);

        if ($request->expectsJson()) {
            return $cobranca;
        }

        return view($cobranca->assinatura_id ? 'dashcortes.empresa-cobranca' : 'dashcortes.cobranca', compact('loja', 'cobranca'));
    }

    public function assinatura(Request $request, LojaModel $loja)
    {
        $assinatura = $loja->assinatura()->firstOrFail();
        $cobrancas = $assinatura->cobrancas()->latest()->paginate(20);
        $ultima = $assinatura->cobrancaAtual();

        return $request->expectsJson() ? compact('assinatura', 'cobrancas') : view('dashcortes.assinatura', compact('loja', 'assinatura', 'cobrancas', 'ultima'));
    }

    public function cancelarAssinatura(LojaModel $loja)
    {
        DB::transaction(function () use ($loja) {
            LojaModel::lockForUpdate()->findOrFail($loja->id);
            $loja->assinatura()->update(['status' => 'cancelada']);
        }, 3);

        return request()->expectsJson() ? response()->noContent() : back();
    }

    public function pagamentos(LojaModel $loja)
    {
        return Cobranca::where('loja_id', $loja->id)->whereNotNull('agendamento_id')->latest()->paginate(30);
    }

    public function webhook(Request $request, CobrancaService $service)
    {
        $token = config('dashcortes.asaas.webhook_token');
        abort_unless(filled($token) && hash_equals($token, (string) $request->header('asaas-access-token')), 401);
        $id = $request->input('payment.id');
        $reference = $request->input('payment.externalReference');
        abort_unless(is_string($id) && strlen($id) <= 255, 422);

        $charge = Cobranca::where('asaas_payment_id', $id)->first();
        if (! $charge && is_string($reference) && Str::isUuid($reference)) {
            $charge = Cobranca::where('referencia', $reference)->whereNull('asaas_payment_id')->whereNotNull('asaas_customer_id')->first();
        }
        if ($charge) {
            $service->reconciliar($charge);
        }

        return response()->noContent();
    }

    private function emitir(Request $request, CobrancaService $service, Cobranca $charge, array $dados)
    {
        abort_unless($charge->metodo === $dados['metodo'], 409, 'Já há uma cobrança com outra forma de pagamento.');
        $charge = $service->emitir($charge, [
            'cpfCnpj' => $dados['cpf_cnpj'], 'name' => $request->user()->name, 'email' => $request->user()->email,
        ]);

        return $request->expectsJson() ? response()->json($charge) : redirect()->route('dashcortes.lojas.cobrancas.show', [$charge->loja, $charge]);
    }

    private function validarPagador(Request $request): array
    {
        return $request->validate([
            'metodo' => ['required', 'in:PIX,CREDIT_CARD'],
            'cpf_cnpj' => ['required', 'string', 'regex:/^(?:[0-9]{11}|[0-9]{14})$/'],
        ]);
    }
}
