<?php

namespace App\DashCortes\Http\Controllers;

use App\DashCortes\Models\AgendamentoModel;
use App\DashCortes\Models\AssinaturaModel;
use App\DashCortes\Models\Cobranca;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\PrecoAssinatura;
use App\DashCortes\Models\User;
use App\DashCortes\Services\AcessoSuporteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function acessoTemporario(Request $request, LojaModel $loja, AcessoSuporteService $acessos)
    {
        $responsavel = $loja->responsavel()->firstOrFail();
        $acessos->iniciar($request, $responsavel);

        return redirect()->route('dashcortes.painel.index', $loja);
    }

    public function index(Request $request)
    {
        $busca = $request->validate(['busca' => ['nullable', 'string', 'max:100']])['busca'] ?? '';
        $lojas = LojaModel::query()->when($busca !== '', function ($query) use ($busca) {
            $query->where(fn ($query) => $query->where('nome', 'like', "%$busca%")
                ->orWhere('slug', 'like', "%$busca%")
                ->orWhereHas('responsavel', fn ($query) => $query->where('name', 'like', "%$busca%")->orWhere('email', 'like', "%$busca%")));
        })->with(['assinatura', 'responsavel:id,name,email'])->orderBy('nome')->paginate(30)->withQueryString();

        $dados = [
            'lojas' => $lojas,
            'total_lojas' => LojaModel::count(),
            'lojas_ativas' => LojaModel::where('ativo', true)->count(),
            'assinaturas' => AssinaturaModel::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'receita_assinaturas_centavos' => Cobranca::whereNotNull('assinatura_id')->where('status', 'pago')->sum('valor_centavos'),
        ];

        if ($request->expectsJson()) {
            return $dados;
        }

        $dados['chamados_pendentes'] = DB::table('dashcortes_chamados')->whereIn('status', ['aberto', 'em_atendimento'])->count();
        $dados['lojas_publicadas'] = LojaModel::where('ativo', true)->where('publicado', true)->count();

        return view('dashcortes.admin', $dados);
    }

    public function loja(Request $request, LojaModel $loja)
    {
        $dados = [
            'loja' => $loja->load('assinatura'),
            'responsavel' => $loja->responsavel()->firstOrFail(['id', 'name', 'email', 'telefone']),
            'recebimento_configurado' => filled($loja->getRawOriginal('asaas_api_key')),
        ];

        if ($request->expectsJson()) {
            return $dados;
        }

        $dados['servicos_ativos'] = $loja->servicos()->where('ativo', true)->count();
        $dados['profissionais_ativos'] = $loja->profissionais()->where('ativo', true)->count();
        $dados['profissionais_com_servicos'] = $loja->profissionais()->where('ativo', true)
            ->whereHas('servicos', fn ($query) => $query->where('dashcortes_servicos.ativo', true)->where('dashcortes_servicos.loja_id', $loja->id))->count();
        $dados['cobrancas'] = $loja->cobrancas()->latest('id')->limit(10)
            ->get(['id', 'assinatura_id', 'status', 'vencimento_em', 'valor_centavos', 'asaas_payment_id']);
        $dados['cobranca_em_aberto'] = $loja->assinatura?->cobrancas()
            ->whereIn('status', ['pendente', 'processando', 'revisao', 'emitindo', 'vencida'])
            ->where(fn ($query) => $query->whereNotNull('asaas_payment_id')->orWhereIn('status', ['revisao', 'emitindo']))->exists();
        $dados['reservas_em_revisao'] = $loja->agendamentos()->where('status', 'pago_revisao')->latest('inicio')->limit(10)
            ->get(['id', 'inicio']);
        $dados['historico'] = DB::table('dashcortes_auditoria_admin')
            ->leftJoin('dashcortes_users', 'dashcortes_users.id', '=', 'dashcortes_auditoria_admin.user_id')
            ->where('alvo', 'loja:'.$loja->id)->whereIn('acao', ['mensalidade_manual', 'cortesia'])
            ->orderByDesc('dashcortes_auditoria_admin.id')->limit(15)
            ->get(['dashcortes_auditoria_admin.acao', 'dashcortes_auditoria_admin.alteracoes', 'dashcortes_auditoria_admin.created_at', 'dashcortes_users.name']);

        return view('dashcortes.admin.loja', $dados);
    }

    public function liberarAssinatura(Request $request, LojaModel $loja)
    {
        $dados = $request->validate([
            'tipo' => ['required', 'in:mensalidade_manual,cortesia'],
            'meses' => ['required_if:tipo,cortesia', 'nullable', 'integer', 'min:1', 'max:12'],
            'vigencia_manual' => ['required', 'string', 'max:10'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);
        $meses = $dados['tipo'] === 'cortesia' ? (int) $dados['meses'] : 1;

        DB::transaction(function () use ($request, $loja, $dados, $meses) {
            $loja = LojaModel::lockForUpdate()->findOrFail($loja->id);
            $assinatura = $loja->assinatura()->firstOrCreate();
            if ($dados['vigencia_manual'] !== ($assinatura->liberada_ate?->toDateString() ?? 'inicial')) {
                throw ValidationException::withMessages(['vigencia_manual' => 'A vigência foi atualizada. Confira o histórico antes de registrar outro período.']);
            }

            $inicio = $assinatura->inicioDaExtensao();
            $fim = $inicio->addMonthsNoOverflow($meses);
            $assinatura->update(['liberada_ate' => $fim->toDateString()]);
            $this->auditar($request, $dados['tipo'], 'loja:'.$loja->id, [
                'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString(),
                'meses' => $meses, 'observacao' => $dados['observacao'] ?? null,
            ]);
        }, 3);

        $mensagem = $dados['tipo'] === 'cortesia' ? 'Cortesia registrada.' : 'Pagamento manual registrado.';

        return $request->expectsJson() ? response()->noContent() : redirect()->route('dashcortes.admin.lojas.show', $loja)->with('status', $mensagem);
    }

    public function situacao(Request $request, LojaModel $loja)
    {
        $dados = $request->validate(['ativo' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $loja, $dados) {
            $loja = LojaModel::lockForUpdate()->findOrFail($loja->id);
            $this->auditar($request, 'situacao_loja', 'loja:'.$loja->id, ['de' => $loja->ativo, 'para' => (bool) $dados['ativo']]);
            $loja->update($dados);
        }, 3);

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Situação da loja atualizada.');
    }

    public function equipe(Request $request, User $user)
    {
        $dados = $request->validate(['papel' => ['required', 'in:cliente,suporte']]);
        DB::transaction(function () use ($request, $user, $dados) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_unless(in_array($user->papel, ['cliente', 'suporte'], true), 409);
            $this->auditar($request, 'permissao_suporte', 'user:'.$user->id, ['de' => $user->papel, 'para' => $dados['papel']]);
            $user->forceFill($dados)->save();
        });

        return response()->noContent();
    }

    public function mensalidade()
    {
        $valor = PrecoAssinatura::atual();
        $reajustes = DB::table('dashcortes_auditoria_admin')
            ->leftJoin('dashcortes_users', 'dashcortes_users.id', '=', 'dashcortes_auditoria_admin.user_id')
            ->where('acao', 'reajuste_mensalidade')->orderByDesc('dashcortes_auditoria_admin.id')->limit(10)
            ->get(['dashcortes_auditoria_admin.alteracoes', 'dashcortes_auditoria_admin.created_at', 'dashcortes_users.name']);

        return view('dashcortes.admin.mensalidade', compact('valor', 'reajustes'));
    }

    public function reajustarMensalidade(Request $request)
    {
        $dados = $request->validate([
            'valor_reais' => ['required', 'string', 'regex:/^\d{1,7}(?:[,.]\d{1,2})?$/D'],
            'valor_atual' => ['required', 'integer'],
        ], [
            'valor_reais.regex' => 'Informe um valor em reais, como 79,90, sem separador de milhar.',
        ]);
        [$reais, $centavos] = array_pad(explode('.', str_replace(',', '.', $dados['valor_reais'])), 2, '');
        $novoValor = (int) $reais * 100 + (int) str_pad($centavos, 2, '0');
        if ($novoValor <= 0) {
            throw ValidationException::withMessages(['valor_reais' => 'A mensalidade precisa ser maior que zero.']);
        }

        $alterou = DB::transaction(function () use ($request, $dados, $novoValor) {
            $preco = PrecoAssinatura::lockForUpdate()->findOrFail(1);
            $valorAnterior = $preco->valorEfetivo();
            if ($novoValor === $valorAnterior) {
                return false;
            }
            if ((int) $dados['valor_atual'] !== $valorAnterior) {
                throw ValidationException::withMessages(['valor_reais' => 'O valor vigente mudou. Confira o novo valor antes de salvar.']);
            }

            $preco->update(['valor_centavos' => $novoValor]);
            $this->auditar($request, 'reajuste_mensalidade', 'plataforma', ['de' => $valorAnterior, 'para' => $novoValor]);

            return true;
        }, 3);

        return redirect()->route('dashcortes.admin.mensalidade')
            ->with('status', $alterou ? 'Mensalidade atualizada.' : 'O valor informado já está em vigor.');
    }

    public function historico()
    {
        return DB::table('dashcortes_auditoria_admin')->orderByDesc('id')->paginate(50);
    }

    public function integracoes(Request $request)
    {
        $dados = [
            'asaas_configurado' => filled(config('dashcortes.asaas.api_key')),
            'webhook_configurado' => filled(config('dashcortes.asaas.webhook_token')),
            'cobrancas_pendentes_de_revisao' => Cobranca::whereIn('status', ['revisao', 'emitindo', 'vencida'])->latest()->limit(30)->get(),
            'reservas_pendentes_de_revisao' => AgendamentoModel::where('status', 'pago_revisao')->latest()->limit(30)->get(),
        ];

        if ($request->expectsJson()) {
            return $dados;
        }

        $lojas = LojaModel::whereIn('id', $dados['cobrancas_pendentes_de_revisao']->pluck('loja_id')
            ->merge($dados['reservas_pendentes_de_revisao']->pluck('loja_id'))->unique())->get(['id', 'nome', 'slug'])->keyBy('id');

        return view('dashcortes.admin.integracoes', [...$dados, 'lojas' => $lojas]);
    }

    public function chamados(Request $request, ?LojaModel $loja = null)
    {
        $dados = $request->validate([
            'status' => ['nullable', 'in:aberto,em_atendimento,resolvido'],
            'loja_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $chamados = DB::table('dashcortes_chamados')->join('dashcortes_lojas', 'dashcortes_lojas.id', '=', 'dashcortes_chamados.loja_id')
            ->when($loja?->id ?? $dados['loja_id'] ?? null, fn ($query, $id) => $query->where('dashcortes_chamados.loja_id', $id))
            ->when($dados['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('dashcortes_chamados.updated_at')->orderByDesc('dashcortes_chamados.id')
            ->paginate(30, ['dashcortes_chamados.*', 'dashcortes_lojas.nome as loja_nome'])->withQueryString();

        return $request->expectsJson() ? $chamados : view('dashcortes.suporte.lista', compact('chamados', 'loja'));
    }

    public function abrirChamado(Request $request, LojaModel $loja)
    {
        $dados = $request->validate(['assunto' => ['required', 'string', 'max:255'], 'mensagem' => ['required', 'string', 'max:4000']]);
        $id = DB::transaction(function () use ($request, $loja, $dados) {
            $id = DB::table('dashcortes_chamados')->insertGetId(['loja_id' => $loja->id, 'assunto' => $dados['assunto'], 'created_at' => now(), 'updated_at' => now()]);
            $this->mensagem($request, $id, $dados['mensagem']);

            return $id;
        });

        return $request->expectsJson() ? response()->json(['id' => $id], 201)
            : redirect()->route('dashcortes.painel.chamados.show', [$loja, $id])->with('status', 'Chamado aberto.');
    }

    public function chamado(Request $request, int $chamado)
    {
        $dados = $this->detalhesChamado($request, $chamado);

        return $request->expectsJson() ? $dados : view('dashcortes.suporte.chamado', [
            ...$dados, 'loja' => LojaModel::findOrFail($dados['chamado']->loja_id), 'admin' => true,
        ]);
    }

    public function chamadoLoja(Request $request, LojaModel $loja, int $chamado)
    {
        $dados = $this->detalhesChamado($request, $chamado, $loja);

        return $request->expectsJson() ? $dados : view('dashcortes.suporte.chamado', [...$dados, 'loja' => $loja, 'admin' => false]);
    }

    public function mensagemLoja(Request $request, LojaModel $loja, int $chamado)
    {
        $dados = $request->validate(['mensagem' => ['required', 'string', 'max:4000']]);
        DB::transaction(function () use ($request, $loja, $chamado, $dados) {
            $registro = DB::table('dashcortes_chamados')->where('id', $chamado)->where('loja_id', $loja->id)->lockForUpdate()->first();
            abort_unless($registro, 404);
            abort_if($registro->status === 'resolvido', 409);
            $this->mensagem($request, $chamado, $dados['mensagem']);
            DB::table('dashcortes_chamados')->where('id', $chamado)->update(['updated_at' => now()]);
        });

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Mensagem enviada.');
    }

    public function responder(Request $request, int $chamado)
    {
        $dados = $request->validate([
            'mensagem' => ['required', 'string', 'max:4000'], 'status' => ['required', 'in:aberto,em_atendimento,resolvido'],
            'prioridade' => ['required', 'in:normal,alta,urgente'],
        ]);
        DB::transaction(function () use ($request, $chamado, $dados) {
            $registro = DB::table('dashcortes_chamados')->where('id', $chamado)->lockForUpdate()->first();
            abort_unless($registro, 404);
            DB::table('dashcortes_chamados')->where('id', $chamado)->update(['status' => $dados['status'], 'prioridade' => $dados['prioridade'], 'updated_at' => now()]);
            $this->mensagem($request, $chamado, $dados['mensagem']);
            $this->auditar($request, 'responder_chamado', 'chamado:'.$chamado, ['status' => $dados['status'], 'prioridade' => $dados['prioridade']]);
        });

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Resposta enviada.');
    }

    private function detalhesChamado(Request $request, int $id, ?LojaModel $loja = null): array
    {
        $registro = DB::table('dashcortes_chamados')->where('id', $id)
            ->when($loja, fn ($query) => $query->where('loja_id', $loja->id))->first();
        abort_unless($registro, 404);

        if ($request->expectsJson()) {
            return ['chamado' => $registro, 'mensagens' => DB::table('dashcortes_mensagens_chamado')->where('chamado_id', $id)->orderBy('id')->paginate(50)];
        }

        return [
            'chamado' => $registro,
            'mensagens' => DB::table('dashcortes_mensagens_chamado')->leftJoin('dashcortes_users', 'dashcortes_users.id', '=', 'dashcortes_mensagens_chamado.user_id')
                ->where('chamado_id', $id)->orderByDesc('dashcortes_mensagens_chamado.id')
                ->paginate(50, ['dashcortes_mensagens_chamado.*', 'dashcortes_users.name as autor']),
        ];
    }

    private function mensagem(Request $request, int $chamado, string $mensagem): void
    {
        DB::table('dashcortes_mensagens_chamado')->insert([
            'chamado_id' => $chamado, 'user_id' => $request->user()->id, 'mensagem' => $mensagem, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function auditar(Request $request, string $acao, string $alvo, array $alteracoes): void
    {
        DB::table('dashcortes_auditoria_admin')->insert([
            'user_id' => $request->user()->id, 'acao' => $acao, 'alvo' => $alvo,
            'alteracoes' => json_encode($alteracoes, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
