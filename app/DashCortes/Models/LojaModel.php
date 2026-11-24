<?php

namespace App\DashCortes\Models;

use App\DashCortes\Services\CoresVitrine;
use App\DashCortes\Services\HorariosLojaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LojaModel extends Model
{
    protected $table = 'dashcortes_lojas';

    protected $guarded = ['id'];

    protected $hidden = ['asaas_api_key', 'asaas_wallet_id'];

    protected function casts(): array
    {
        return [
            'asaas_api_key' => 'encrypted',
            'horarios_funcionamento' => 'array',
            'galeria' => 'array',
            'ativo' => 'boolean',
            'publicado' => 'boolean',
            'pagamento_antecipado' => 'boolean',
            'cliente_escolhe_pagamento' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function capaDaVitrine(): ?string
    {
        return $this->imagem_capa ?: ($this->slug === 'manela-barbearia' ? asset('dashcortes-assets/storefront/manela-interior.png') : null);
    }

    public function fotosDaGaleria(): array
    {
        return collect($this->galeria ?? [])->map(function ($foto, $indice) {
            if (is_string($foto)) {
                return ['url' => $foto, 'categoria' => 'cortes', 'legenda' => '', 'destaque' => $indice === 0];
            }

            return [
                'url' => $foto['url'] ?? '',
                'categoria' => in_array($foto['categoria'] ?? '', ['cortes', 'barbearia'], true) ? $foto['categoria'] : 'cortes',
                'legenda' => $foto['legenda'] ?? '',
                'destaque' => (bool) ($foto['destaque'] ?? false),
            ];
        })->filter(fn ($foto) => filled($foto['url']))->values()->all();
    }

    public function coresDaVitrine(): CoresVitrine
    {
        return new CoresVitrine($this->cor, $this->cor_fundo, $this->cor_texto);
    }

    public function preferenciaPagamento(): string
    {
        if (! $this->pagamento_antecipado) {
            return 'local';
        }

        return $this->cliente_escolhe_pagamento ? 'ambos' : 'online';
    }

    public function recebimentoOnlineConfigurado(): bool
    {
        return config('dashcortes.recebimento') === 'direto' && filled($this->asaas_api_key);
    }

    public function formasPagamentoDisponiveis(): array
    {
        $formas = $this->preferenciaPagamento() === 'online' ? [] : ['local'];
        if ($this->pagamento_antecipado && $this->recebimentoOnlineConfigurado()) {
            $formas[] = 'online';
        }

        return $formas;
    }

    public function estaDisponivel(): bool
    {
        if (! $this->ativo || ! $this->publicado) {
            return false;
        }

        return $this->temAcessoAoPainel();
    }

    public function temAcessoAoPainel(): bool
    {
        return PrecoAssinatura::atual() <= 0
            || $this->assinatura?->vigenteAte()?->toDateString() > today(HorariosLojaService::TIMEZONE)->toDateString();
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function servicos(): HasMany
    {
        return $this->hasMany(ServicoModel::class, 'loja_id');
    }

    public function servicoDestaque(): BelongsTo
    {
        return $this->belongsTo(ServicoModel::class, 'servico_destaque_id');
    }

    public function profissionais(): HasMany
    {
        return $this->hasMany(Profissional::class, 'loja_id');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(AgendamentoModel::class, 'loja_id');
    }

    public function cobrancas(): HasMany
    {
        return $this->hasMany(Cobranca::class, 'loja_id');
    }

    public function assinatura(): HasOne
    {
        return $this->hasOne(AssinaturaModel::class, 'loja_id');
    }
}
