<?php

namespace App\DashCortes\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\DashCortes\Notifications\ResetPassword($token));
    }
    protected $table = 'dashcortes_users';

    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'telefone'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['papel' => 'cliente'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function loja(): HasOne
    {
        return $this->hasOne(LojaModel::class, 'user_id');
    }
}
