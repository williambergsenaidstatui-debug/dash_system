<?php

namespace App\DashCortes\Http\Controllers;

use App\DashCortes\Models\AgendamentoModel;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Services\AgendaService;
use App\DashCortes\Services\FotosLojaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class AgendamentoController extends Controller
{
    public function loja(LojaModel $loja)
    {
        abort_unless($loja->estaDisponivel(), 404);
        $loja->load([
            'servicos' => fn ($query) => $query->where('ativo', true)->orderByRaw('id = ? desc', [$loja->servico_destaque_id])->orderBy('nome'),
            'profissionais' => fn ($query) => $query->where('ativo', true)->orderBy('ordem_vitrine')->orderBy('nome'),
            'servicoDestaque' => fn ($query) => $query->where('ativo', true),
        ]);

        if (request()->expectsJson()) {
            return $loja;
        }

        $loja->profissionais->load('servicos:id');
        $profissionaisPorServico = [];
        foreach ($loja->profissionais as $profissional) {
            foreach ($profissional->servicos as $servico) {
                $profissionaisPorServico[$servico->id][] = $profissional->id;
            }
        }

        return view('dashcortes.loja', compact('loja', 'profissionaisPorServico'));
    }

    public function portfolio(LojaModel $loja)
    {
        abort_unless($loja->estaDisponivel(), 404);
        $fotosGaleria = $loja->fotosDaGaleria();
        abort_if($fotosGaleria === [], 404);

        return view('dashcortes.loja-portfolio', compact('loja', 'fotosGaleria'));
    }

    public function foto(LojaModel $loja, string $foto, FotosLojaService $fotos)
    {
        $url = route('dashcortes.lojas.foto', [$loja, $foto], false);
        $dono = Gate::allows('dashcortes.gerenciar-loja', $loja);
        $visivel = in_array($url, [$loja->imagem, $loja->imagem_capa, ...array_column($loja->fotosDaGaleria(), 'url')], true)
            || $loja->profissionais()->where('ativo', true)->where('imagem', $url)->exists();
        abort_unless($dono || ($loja->estaDisponivel() && $visivel), 404);

        $disk = Storage::disk('local');
        $caminho = $fotos->caminho($loja, $foto);
        abort_unless($disk->exists($caminho), 404);

        return response()->file($disk->path($caminho), ['Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function disponibilidade(Request $request, LojaModel $loja, AgendaService $agenda)
    {
        abort_unless($loja->estaDisponivel(), 404);
        $dados = $request->validate([
            ...$this->regrasServicos(),
            'data' => ['required', 'date_format:Y-m-d'],
            'profissional_id' => ['nullable', 'integer'],
        ]);
        $servicos = $agenda->servicos($loja, $dados['servicos']);
        $profissionais = $agenda->profissionais($loja, $servicos)
            ->when(isset($dados['profissional_id']), fn ($query) => $query->whereKey($dados['profissional_id']))
            ->orderBy('ordem_vitrine')->orderBy('nome')->get();

        return response()->json([
            'valor_centavos' => $servicos->sum('preco_centavos'),
            'duracao_minutos' => $servicos->sum('duracao_minutos'),
            'profissionais' => $profissionais->map(fn ($profissional) => [
                'id' => $profissional->id, 'nome' => $profissional->nome,
                'imagem' => $profissional->imagem, 'especialidade' => $profissional->especialidade,
                'vagas' => $agenda->disponibilidade($loja, $profissional, $dados['data'], $servicos->sum('duracao_minutos')),
            ]),
        ]);
    }

    public function reservar(Request $request, LojaModel $loja, AgendaService $agenda)
    {
        Gate::authorize('dashcortes.cliente');
        $dados = $request->validate([
            ...$this->regrasServicos(),
            'profissional_id' => ['required', 'integer'],
            'inicio' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'forma_pagamento' => ['nullable', 'in:local,online,pix,cartao'],
        ]);
        $reserva = $agenda->reservar($loja, $request->user()->id, $dados);

        return $request->expectsJson() ? response()->json($reserva, 201) : redirect()->route('dashcortes.lojas.agendamentos.show', [$loja, $reserva]);
    }

    public function index(Request $request, LojaModel $loja)
    {
        Gate::authorize('dashcortes.cliente');
        $reservas = $loja->agendamentos()->where('user_id', $request->user()->id)->with('profissional:id,nome')
            ->latest('inicio')->paginate(20);

        return $request->expectsJson() ? $reservas : view('dashcortes.reservas', compact('loja', 'reservas'));
    }

    public function show(Request $request, LojaModel $loja, AgendamentoModel $agendamento)
    {
        $this->autorizar($request, $agendamento);
        $agendamento->load('loja:id,slug,nome', 'profissional:id,nome', 'cobranca');

        return $request->expectsJson() ? $agendamento : view('dashcortes.reserva', compact('loja', 'agendamento'));
    }

    public function alterar(Request $request, LojaModel $loja, AgendamentoModel $agendamento, AgendaService $agenda)
    {
        $this->autorizar($request, $agendamento);
        $dados = $request->validate(['inicio' => ['required', 'date_format:Y-m-d\TH:i:sP']]);
        $reserva = $agenda->alterar($agendamento, $dados['inicio'], $request->user()->papel === 'empresa');

        return $request->expectsJson() ? $reserva : back();
    }

    public function calendario(Request $request, LojaModel $loja, AgendamentoModel $agendamento)
    {
        $this->autorizar($request, $agendamento);
        abort_unless($agendamento->status === 'confirmado', 409);
        $inicio = $agendamento->inicio->utc()->format('Ymd\THis\Z');
        $fim = $agendamento->fim->utc()->format('Ymd\THis\Z');
        $criado = $agendamento->created_at->utc()->format('Ymd\THis\Z');
        $evento = implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//DashCortes//Agendamentos//PT-BR',
            'BEGIN:VEVENT', "UID:reserva-{$agendamento->id}@dashcortes", "DTSTAMP:$criado",
            "DTSTART:$inicio", "DTEND:$fim", 'SUMMARY:Agendamento DashCortes', 'END:VEVENT', 'END:VCALENDAR', '',
        ]);

        return response($evento, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="dashcortes.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function cancelar(Request $request, LojaModel $loja, AgendamentoModel $agendamento, AgendaService $agenda)
    {
        $this->autorizar($request, $agendamento);
        $reserva = $agenda->alterar($agendamento, null, $request->user()->papel === 'empresa');

        return $request->expectsJson() ? $reserva : back();
    }

    private function autorizar(Request $request, AgendamentoModel $agendamento): void
    {
        abort_unless($request->user()->id === $agendamento->user_id || Gate::allows('dashcortes.gerenciar-loja', $agendamento->loja), 404);
        abort_if($request->user()->papel === 'empresa' && ! $agendamento->loja->temAcessoAoPainel(), 402);
    }

    private function regrasServicos(): array
    {
        return ['servicos' => ['required', 'array', 'min:1', 'max:12'], 'servicos.*' => ['required', 'integer', 'distinct']];
    }
}
