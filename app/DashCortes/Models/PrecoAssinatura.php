<?php

namespace App\DashCortes\Models;

use Illuminate\Database\Eloquent\Model;

class PrecoAssinatura extends Model
{
    protected $table = 'dashcortes_precos_assinatura';

    public $timestamps = false;

    protected $fillable = ['valor_centavos'];

    protected function casts(): array
    {
        return ['valor_centavos' => 'integer'];
    }

    public static function atual(): int
    {
        return self::findOrFail(1)->valorEfetivo();
    }

    public function valorEfetivo(): int
    {
        return $this->valor_centavos ?? config('dashcortes.mensalidade_centavos');
    }
}
