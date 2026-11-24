<?php

namespace App\DashCortes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profissional extends Model
{
    protected $table = 'dashcortes_profissionais';

    protected $fillable = ['nome', 'especialidade', 'imagem', 'ativo', 'horarios_funcionamento', 'ordem_vitrine'];

    protected function casts(): array
    {
        return ['horarios_funcionamento' => 'array', 'ativo' => 'boolean'];
    }

    public function servicos(): BelongsToMany
    {
        return $this->belongsToMany(ServicoModel::class, 'dashcortes_profissional_servico', 'profissional_id', 'servico_id');
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(AgendamentoModel::class);
    }

    public function bloqueios(): HasMany
    {
        return $this->hasMany(Bloqueio::class);
    }
}
