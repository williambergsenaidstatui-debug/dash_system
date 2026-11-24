<?php

namespace App\DashCortes\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigirAssinatura
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('dashcortes_acesso_suporte')) {
            return $next($request);
        }

        $loja = $request->route('loja');
        if (! $loja->temAcessoAoPainel()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Ative a assinatura para acessar o painel.'], 402)
                : redirect()->route('dashcortes.painel.assinatura', $loja);
        }

        return $next($request);
    }
}
