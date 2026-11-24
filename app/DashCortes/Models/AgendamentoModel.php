<?php

namespace App\DashCortes\Models;

use App\DashCortes\Services\HorariosLojaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class AgendamentoModel extends Model
{
    protected $table = 'dashcortes_agendamentos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['inicio' => 'immutable_datetime', 'fim' => 'immutable_datetime', 'reserva_ate' => 'immutable_datetime', 'itens' => 'array'];
    }

    public function loja(): BelongsTo
    {
        return $this->belongsTo(LojaModel::class);
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(Profissional::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cobranca(): HasOne
    {
        return $this->hasOne(Cobranca::class, 'agendamento_id');
    }

    public function prepararCobranca(string $metodo): Cobranca
    {
        return $this->cobranca()->firstOrCreate([], [
            'referencia' => Str::uuid()->toString(),
            'loja_id' => $this->loja_id,
            'user_id' => $this->user_id,
            'metodo' => $metodo,
            'valor_centavos' => $this->valor_centavos,
            'vencimento_em' => today(HorariosLojaService::TIMEZONE)->toDateString(),
        ]);
    }
}
