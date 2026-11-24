<?php

namespace App\DashCortes\Models;

use Illuminate\Database\Eloquent\Model;

class Bloqueio extends Model
{
    protected $table = 'dashcortes_bloqueios';

    protected $fillable = ['inicio', 'fim', 'motivo'];

    protected function casts(): array
    {
        return ['inicio' => 'immutable_datetime', 'fim' => 'immutable_datetime'];
    }
}
