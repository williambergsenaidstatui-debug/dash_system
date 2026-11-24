<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList([
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ], \App\DashCortes\Http\Middleware\ContextoDashCortes::class);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('dashcortes', 'dashcortes/*')) {
                return $request->route('loja')
                    ? route('dashcortes.lojas.login', $request->route('loja'))
                    : route('dashcortes.login');
            }
            return route('login');
        });
        $middleware->redirectUsersTo(fn (\Illuminate\Http\Request $request) =>
            $request->is('dashcortes', 'dashcortes/*')
                ? ($request->route('loja') ? route('dashcortes.lojas.show', $request->route('loja')) : route('dashcortes.conta'))
                : ($request->user()->can('access-dashboard') ? route('dashboard') : route('profile.edit'))
        );

        $middleware->validateCsrfTokens(except: ['dashcortes/webhooks/asaas']);

        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['cpf_cnpj', 'asaas_api_key']);
    })->create();
