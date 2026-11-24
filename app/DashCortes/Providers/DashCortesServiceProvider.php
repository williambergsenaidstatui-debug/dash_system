<?php

namespace App\DashCortes\Providers;

use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DashCortesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::model('loja', LojaModel::class);
        Gate::define('dashcortes.gerenciar-loja', fn ($user, LojaModel $loja) => $user instanceof User && $user->papel === 'empresa' && $user->id === $loja->user_id);
        Gate::define('dashcortes.cliente', fn ($user) => $user instanceof User && $user->papel === 'cliente');
        Gate::define('dashcortes.equipe', fn ($user) => $user instanceof User && in_array($user->papel, ['empresa', 'admin', 'suporte'], true));
        Gate::define('dashcortes.administrar', fn ($user) => $user instanceof User && $user->papel === 'admin');
        Gate::define('dashcortes.atender-suporte', fn ($user) => $user instanceof User && in_array($user->papel, ['admin', 'suporte'], true));
    }
}
