<?php

namespace App\DashCortes\Services;

use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\Profissional;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class HorariosLojaService
{
    public const TIMEZONE = 'America/Sao_Paulo';

    public const DIAS = [1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 0 => 'Domingo'];

    public function expedienteSemanal(LojaModel $loja, Profissional $profissional): array
    {
        $expediente = [];
        foreach ($loja->horarios_funcionamento['dias'] ?? [] as $dia => $periodos) {
            foreach ($periodos as $lojaAberta) {
                foreach ($profissional->horarios_funcionamento['dias'][$dia] ?? [] as $turno) {
                    $inicio = max($lojaAberta['inicio'], $turno['inicio']);
                    $fim = min($lojaAberta['fim'], $turno['fim']);
                    if ($inicio < $fim) {
                        $expediente[$dia][] = ['inicio' => $inicio, 'fim' => $fim];
                    }
                }
            }
        }

        return $expediente;
    }

    public function periodos(LojaModel $store, string $date): array
    {
        $hours = $store->horarios_funcionamento;
        if (! is_array($hours) || in_array($date, $hours['datas_fechadas'] ?? [], true)) {
            return [];
        }
        $day = CarbonImmutable::parse($date, self::TIMEZONE)->dayOfWeek;

        return collect($hours['dias'][(string) $day] ?? [])->sortBy('inicio')->values()->all();
    }

    public function permite(LojaModel $store, CarbonInterface $start, int $duration): bool
    {
        $local = CarbonImmutable::instance($start)->setTimezone(self::TIMEZONE);
        if ($local->second !== 0 || $local->micro !== 0 || $duration < 1) {
            return false;
        }
        $interval = max(5, (int) ($store->horarios_funcionamento['intervalo_minutos'] ?? 30));
        foreach ($this->periodos($store, $local->toDateString()) as $period) {
            $opening = CarbonImmutable::parse($local->toDateString().' '.$period['inicio'], self::TIMEZONE);
            $closing = CarbonImmutable::parse($local->toDateString().' '.$period['fim'], self::TIMEZONE);
            if ($local->gte($opening) && $local->addMinutes($duration)->lte($closing) && (int) $opening->diffInMinutes($local) % $interval === 0) {
                return true;
            }
        }

        return false;
    }

    public function vagas(LojaModel $store, string $date, int $duration, array $blocks): array
    {
        $slots = [];
        $interval = max(5, (int) ($store->horarios_funcionamento['intervalo_minutos'] ?? 30));
        foreach ($this->periodos($store, $date) as $period) {
            $start = CarbonImmutable::parse($date.' '.$period['inicio'], self::TIMEZONE);
            $closing = CarbonImmutable::parse($date.' '.$period['fim'], self::TIMEZONE);
            for (; $start->addMinutes($duration)->lte($closing); $start = $start->addMinutes($interval)) {
                $end = $start->addMinutes($duration);
                if (! $start->isFuture()) {
                    continue;
                }
                $conflict = collect($blocks)->contains(fn ($block) => $block['inicio']->lt($end) && $block['fim']->gt($start));
                if (! $conflict) {
                    $slots[$start->toIso8601String()] = ['horario' => $start->format('H:i'), 'inicio' => $start->utc()->toIso8601String(), 'disponivel' => true];
                }
            }
        }

        return array_values($slots);
    }
}
