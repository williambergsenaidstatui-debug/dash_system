<?php

namespace App\DashCortes\Services;

use App\DashCortes\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AcessoSuporteService
{
    public const DURACAO_MINUTOS = 10;

    public function iniciar(Request $request, User $alvo): void
    {
        abort_unless($request->user()?->papel === 'admin', 403);
        abort_unless($alvo->papel === 'empresa', 404);
        abort_if($request->session()->has('dashcortes_acesso_suporte'), 409, 'Já existe um acesso de suporte ativo.');

        $admin = $request->user();
        $expira = now()->addMinutes(self::DURACAO_MINUTOS);
        DB::table('dashcortes_auditoria_admin')->insert([
            'user_id' => $admin->id,
            'acao' => 'acesso_suporte_iniciado',
            'alvo' => 'usuario:'.$alvo->id,
            'alteracoes' => json_encode([
                'conta' => $alvo->email,
                'expira_em' => $expira->toIso8601String(),
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        Auth::guard('dashcortes')->login($alvo);
        $request->session()->regenerate();
        $request->session()->put('dashcortes_acesso_suporte', [
            'admin_id' => $admin->id,
            'usuario_id' => $alvo->id,
            'expira_em' => $expira->timestamp,
        ]);
    }

    public function encerrar(Request $request): void
    {
        $acesso = $request->session()->get('dashcortes_acesso_suporte');
        if (! is_array($acesso)) {
            return;
        }

        $admin = User::whereKey($acesso['admin_id'] ?? null)->where('papel', 'admin')->first();
        if ($admin) {
            DB::table('dashcortes_auditoria_admin')->insert([
                'user_id' => $admin->id,
                'acao' => 'acesso_suporte_encerrado',
                'alvo' => 'usuario:'.($acesso['usuario_id'] ?? 'desconhecido'),
                'alteracoes' => json_encode(['encerrado_em' => now()->toIso8601String()], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            Auth::guard('dashcortes')->login($admin);
            $request->session()->regenerate();
            $request->session()->forget('dashcortes_acesso_suporte');

            return;
        }

        Auth::guard('dashcortes')->logout();
        $request->session()->forget('dashcortes_acesso_suporte');
        $request->session()->regenerate();
        $request->session()->regenerateToken();
    }
}
