<?php

namespace App\DashCortes\Models;

use App\DashCortes\Services\HorariosLojaService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssinaturaModel extends Model
{
    protected $table = 'dashcortes_assinaturas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ativa_ate' => 'immutable_date', 'liberada_ate' => 'immutable_date'];
    }

    public function cobrancas(): HasMany
    {
        return $this->hasMany(Cobranca::class, 'assinatura_id');
    }

    public function cicloAtual(): string
    {
        return 'assinatura:'.$this->id.':'.($this->vigenteAte()?->toDateString() ?? 'inicial');
    }

    public function vigenteAte(): ?CarbonImmutable
    {
        return max($this->ativa_ate, $this->liberada_ate);
    }

    public function inicioDaExtensao(): CarbonImmutable
    {
        return max(today(HorariosLojaService::TIMEZONE)->toImmutable(), $this->vigenteAte());
    }

    public function cobrancaAtual(): ?Cobranca
    {
        return $this->cobrancas()
            ->where(function (Builder $query) {
                $query->where('ciclo', $this->cicloAtual());

                if ($this->liberada_ate) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->whereIn('status', ['pendente', 'processando', 'revisao', 'emitindo', 'vencida'])
                        ->where(fn (Builder $query) => $query->whereNotNull('asaas_payment_id')
                            ->orWhereIn('status', ['revisao', 'emitindo'])));
                }
            })
            ->latest('id')->first();
    }
}
