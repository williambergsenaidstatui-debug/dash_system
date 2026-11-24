<?php

namespace App\DashCortes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cobranca extends Model
{
    protected $table = 'dashcortes_cobrancas';

    protected $guarded = ['id'];

    protected $hidden = ['asaas_payment_id', 'asaas_customer_id', 'referencia'];

    protected function casts(): array
    {
        return ['vencimento_em' => 'immutable_date', 'pago_em' => 'immutable_datetime', 'pix' => 'array'];
    }

    public function loja(): BelongsTo
    {
        return $this->belongsTo(LojaModel::class);
    }

    public function agendamento(): BelongsTo
    {
        return $this->belongsTo(AgendamentoModel::class);
    }

    public function assinatura(): BelongsTo
    {
        return $this->belongsTo(AssinaturaModel::class);
    }
}
