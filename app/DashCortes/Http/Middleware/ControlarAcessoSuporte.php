<?php

namespace App\DashCortes\Http\Middleware;

use App\DashCortes\Services\AcessoSuporteService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ControlarAcessoSuporte
{
    public function __construct(private AcessoSuporteService $acessos) {}

    public function handle(Request $request, Closure $next): Response
    {
        $acesso = $request->session()->get('dashcortes_acesso_suporte');
        if (! is_array($acesso)) {
            return $next($request);
        }

        if ((int) ($acesso['expira_em'] ?? 0) <= now()->timestamp
            || (int) ($acesso['usuario_id'] ?? 0) !== (int) ($request->user()?->id ?? 0)) {
            $this->acessos->encerrar($request);

            return redirect()->route('dashcortes.admin.index')->with('status', 'O acesso temporário foi encerrado. Você voltou à conta de administrador.');
        }

        return $next($request);
    }
}
