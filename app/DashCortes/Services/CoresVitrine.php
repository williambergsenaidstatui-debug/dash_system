<?php

namespace App\DashCortes\Services;

class CoresVitrine
{
    public const DESTAQUE_PADRAO = '#343c2f';

    public const FUNDO_PADRAO = '#f0e6d6';

    public const TEXTO_PADRAO = '#191715';

    public const HEX = '/^#[0-9a-f]{6}$/iD';

    public readonly string $destaque;

    public readonly string $fundo;

    public readonly string $texto;

    public function __construct(?string $destaque, ?string $fundo, ?string $texto = null)
    {
        // A cor azul era preenchida pelo banco mesmo nas lojas que usavam o tema dourado.
        $azulLegado = $fundo === null && strtolower($destaque ?? '') === '#17365d';
        $this->destaque = ! $azulLegado && preg_match(self::HEX, $destaque ?? '') ? strtolower($destaque) : self::DESTAQUE_PADRAO;
        $this->fundo = preg_match(self::HEX, $fundo ?? '') ? strtolower($fundo) : self::FUNDO_PADRAO;
        $textoPadrao = $this->fundo === self::FUNDO_PADRAO && $this->destaque === self::DESTAQUE_PADRAO
            ? self::TEXTO_PADRAO : $this->textoSobre($this->fundo);
        $this->texto = preg_match(self::HEX, $texto ?? '') && $this->contraste($texto, $this->fundo) >= 4.5
            ? strtolower($texto) : $textoPadrao;
    }

    public function personalizada(): bool
    {
        return $this->destaque !== self::DESTAQUE_PADRAO
            || $this->fundo !== self::FUNDO_PADRAO
            || $this->texto !== self::TEXTO_PADRAO;
    }

    public function css(): string
    {
        $cores = [
            '--bg' => $this->fundo, '--accent' => $this->destaque,
            '--panel' => '#e9dece', '--text' => '#191715', '--muted' => '#625c52',
            '--accent-text' => '#343c2f', '--accent-hover' => '#454f3d', '--on-accent' => '#f0e6d6',
            '--border' => '#c9bdab', '--control-border' => '#9e927f', '--field' => '#f6eee2',
            'color-scheme' => 'light',
        ];

        if ($this->personalizada()) {
            $texto = $this->texto;
            $claro = $this->textoSobre($this->fundo) === '#000000';
            $painel = $this->misturar($this->fundo, $texto, .05);
            if ($this->contraste($painel, $texto) < 4.5) {
                $painel = $this->fundo;
            }
            $sobreDestaque = $this->contraste($texto, $this->destaque) >= 4.5
                ? $texto : $this->textoSobre($this->destaque);
            $destinoHover = $this->textoSobre($sobreDestaque);
            $cores = array_replace($cores, [
                '--panel' => $painel,
                '--text' => $texto,
                '--muted' => $this->comContraste($this->misturar($texto, $this->fundo, .27), $texto, $painel),
                '--accent-text' => $this->comContraste($this->destaque, $texto, $painel),
                '--accent-hover' => $this->misturar($this->destaque, $destinoHover, .14),
                '--on-accent' => $sobreDestaque,
                'color-scheme' => $claro ? 'light' : 'dark',
            ]);
        }

        return implode(';', array_map(fn ($nome, $valor) => "$nome:$valor", array_keys($cores), $cores));
    }

    private function textoSobre(string $fundo): string
    {
        return $this->contraste('#000000', $fundo) >= $this->contraste('#ffffff', $fundo) ? '#000000' : '#ffffff';
    }

    private function comContraste(string $cor, string $texto, string $painel): string
    {
        for ($peso = 0; $peso < 1; $peso += .1) {
            $candidata = $this->misturar($cor, $texto, $peso);
            if ($this->contraste($candidata, $this->fundo) >= 4.5 && $this->contraste($candidata, $painel) >= 4.5) {
                return $candidata;
            }
        }

        return $texto;
    }

    private function contraste(string $a, string $b): float
    {
        $a = $this->luminancia($a) + .05;
        $b = $this->luminancia($b) + .05;

        return max($a, $b) / min($a, $b);
    }

    private function luminancia(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $valor) {
            $canal = $valor / 255;

            return $canal <= .04045 ? $canal / 12.92 : (($canal + .055) / 1.055) ** 2.4;
        }, $this->canais($hex));

        return .2126 * $r + .7152 * $g + .0722 * $b;
    }

    private function misturar(string $a, string $b, float $peso): string
    {
        $canais = array_map(fn ($origem, $destino) => (int) round($origem * (1 - $peso) + $destino * $peso), $this->canais($a), $this->canais($b));

        return sprintf('#%02x%02x%02x', ...$canais);
    }

    private function canais(string $hex): array
    {
        return array_map(hexdec(...), str_split(substr($hex, 1), 2));
    }
}
