<?php

namespace App\DashCortes\Models;

use Illuminate\Database\Eloquent\Model;

class ServicoModel extends Model
{
    protected $table = 'dashcortes_servicos';

    protected $fillable = ['nome', 'descricao', 'preco_centavos', 'duracao_minutos', 'ativo'];
}
