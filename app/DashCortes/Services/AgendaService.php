<?php

namespace App\DashCortes\Services;

use App\DashCortes\Models\AgendamentoModel;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\Profissional;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendaService
{
    public function __construct(private HorariosLojaService $horarios) {}

    public function servicos(LojaModel $loja, array $ids): Collection
    {
        $servicos = $loja->servicos()->where('ativo', true)->whereKey($ids)->orderBy('id')->get();
        if ($servicos->count() !== count($ids)) {
            throw ValidationException::withMessages(['servicos' => 'Escolha serviços ativos deste estabelecimento.']);
        }

        return $servicos;
    }

    public function profissionais(LojaModel $loja, Collection $servicos): Builder
    {
        return $loja->profissionais()->getQuery()->where('ativo', true)
            ->whereHas('servicos', fn (Builder $query) => $query->whereKey($servicos->modelKeys()), '=', $servicos->count());
    }

    public function disponibilidade(LojaModel $loja, Profissional $profissional, string $data, int $duracao, ?int $ignorar = null): array
    {
        $inicio = CarbonImmutable::parse($data, HorariosLojaService::TIMEZONE)->startOfDay()->utc();
        $fim = $inicio->addDay();
        $blocks = $profissional->bloqueios()->where('inicio', '<', $fim)->where('fim', '>', $inicio)->get()->toBase()
            ->map(fn ($bloqueio) => ['inicio' => $bloqueio->inicio, 'fim' => $bloqueio->fim])
            ->merge($this->reservas($profissional, $ignorar)->where('inicio', '<', $fim)->where('fim', '>', $inicio)->get()
                ->map(fn ($reserva) => ['inicio' => $reserva->inicio, 'fim' => $reserva->fim]))
            ->all();

        return array_values(array_filter($this->horarios->vagas($loja, $data, $duracao, $blocks), function (array $vaga) use ($profissional, $duracao) {
            return $this->dentroDoExpediente($profissional, CarbonImmutable::parse($vaga['inicio']), $duracao);
        }));
    }

    public function dentroDoExpediente(Profissional $profissional, CarbonImmutable $inicio, int $duracao): bool
    {
        $expediente = $profissional->horarios_funcionamento;
        if ($expediente === null) {
            return true;
        }

        $local = $inicio->setTimezone(HorariosLojaService::TIMEZONE);
        if (in_array($local->toDateString(), $expediente['datas_fechadas'] ?? [], true)) {
            return false;
        }

        return collect($expediente['dias'][$local->dayOfWeek] ?? [])->contains(
            fn ($periodo) => $local->format('H:i') >= $periodo['inicio'] && $local->addMinutes($duracao)->isSameDay($local)
                && $local->addMinutes($duracao)->format('H:i') <= $periodo['fim']
        );
    }

    public function reservas(Profissional $profissional, ?int $ignorar = null): Builder
    {
        return $profissional->agendamentos()->getQuery()
            ->when($ignorar !== null, fn (Builder $query) => $query->whereKeyNot($ignorar))
            ->where(fn (Builder $query) => $query->where('status', 'confirmado')
                ->orWhere(fn (Builder $query) => $query->where('status', 'aguardando_pagamento')->where('reserva_ate', '>', now())));
    }

    public function reservar(LojaModel $loja, int $cliente, array $dados): AgendamentoModel
    {
        return DB::transaction(function () use ($loja, $cliente, $dados) {
            $loja = LojaModel::lockForUpdate()->findOrFail($loja->id);
            abort_unless($loja->estaDisponivel(), 404);
            $servicos = $this->servicos($loja, $dados['servicos']);
            $profissional = $this->profissionais($loja, $servicos)->find($dados['profissional_id']);
            if (! $profissional) {
                throw ValidationException::withMessages(['profissional_id' => 'O profissional precisa realizar todos os serviços escolhidos.']);
            }

            $inicio = $this->validarVaga($loja, $profissional, $dados['inicio'], $servicos->sum('duracao_minutos'));
            $valor = $servicos->sum('preco_centavos');
            $escolha = $dados['forma_pagamento'] ?? null;
            $metodo = match ($escolha) {
                'pix' => 'PIX',
                'cartao' => 'CREDIT_CARD',
                default => null,
            };
            $forma = 'gratuito';
            if ($valor > 0) {
                $formas = $loja->formasPagamentoDisponiveis();
                $forma = $metodo ? 'online' : ($escolha ?? $formas[0] ?? null);
                if (! in_array($forma, $formas, true)) {
                    throw ValidationException::withMessages(['forma_pagamento' => 'A forma de pagamento escolhida está indisponível. Confira as opções da loja.']);
                }
            }
            $antecipado = $forma === 'online';

            $reserva = $loja->agendamentos()->create([
                'user_id' => $cliente,
                'profissional_id' => $profissional->id,
                'inicio' => $inicio,
                'fim' => $inicio->addMinutes($servicos->sum('duracao_minutos')),
                'duracao_minutos' => $servicos->sum('duracao_minutos'),
                'valor_centavos' => $valor,
                'forma_pagamento' => $forma,
                'itens' => $servicos->map->only(['id', 'nome', 'preco_centavos', 'duracao_minutos'])->all(),
                'status' => $antecipado ? 'aguardando_pagamento' : 'confirmado',
                'reserva_ate' => $antecipado ? now()->addMinutes(15)->min($inicio) : null,
            ]);
            if ($antecipado && $metodo) {
                $reserva->prepararCobranca($metodo);
            }

            return $reserva;
        }, 3);
    }

    public function alterar(AgendamentoModel $agendamento, ?string $novoInicio, bool $empresa = false): AgendamentoModel
    {
        return DB::transaction(function () use ($agendamento, $novoInicio, $empresa) {
            $loja = LojaModel::lockForUpdate()->findOrFail($agendamento->loja_id);
            $agendamento = AgendamentoModel::lockForUpdate()->findOrFail($agendamento->id);
            abort_unless(in_array($agendamento->status, ['confirmado', 'aguardando_pagamento'], true), 409, 'Esta reserva não pode mais ser alterada.');
            abort_unless($empresa || $agendamento->inicio->gt(now()->addMinutes($loja->antecedencia_cancelamento)), 409, 'O prazo para alterar este agendamento terminou.');
            if ($novoInicio === null) {
                $agendamento->update(['status' => 'cancelado', 'reserva_ate' => null]);

                return $agendamento;
            }

            abort_unless($loja->estaDisponivel() && $agendamento->status === 'confirmado' && $agendamento->profissional->ativo, 409);
            $inicio = $this->validarVaga($loja, $agendamento->profissional, $novoInicio, $agendamento->duracao_minutos, $agendamento->id);
            $agendamento->update(['inicio' => $inicio, 'fim' => $inicio->addMinutes($agendamento->duracao_minutos)]);

            return $agendamento;
        }, 3);
    }

    private function validarVaga(LojaModel $loja, Profissional $profissional, string $inicio, int $duracao, ?int $ignorar = null): CarbonImmutable
    {
        $inicio = CarbonImmutable::parse($inicio)->utc();
        $data = $inicio->setTimezone(HorariosLojaService::TIMEZONE)->toDateString();
        if (! collect($this->disponibilidade($loja, $profissional, $data, $duracao, $ignorar))->contains('inicio', $inicio->toIso8601String())) {
            throw ValidationException::withMessages(['inicio' => 'Este horário não está mais disponível. Escolha outro.']);
        }

        return $inicio;
    }
}
