<?php

namespace App\DashCortes\Http\Controllers;

use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\User;
use App\DashCortes\Services\AcessoSuporteService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class ContaController extends Controller
{
    public function formularioLoja(Request $request, LojaModel $loja)
    {
        abort_unless($loja->estaDisponivel(), 404);

        return view('dashcortes.auth', [
            'loja' => $loja, 'modo' => $request->route('modo'),
            'token' => $request->route('token'), 'email' => $request->query('email'),
        ]);
    }

    public function cadastro(Request $request)
    {
        $empresa = $request->route('empresa', false);
        $loja = $this->lojaPublica($request);
        abort_unless($empresa || $loja, 404);
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:dashcortes_users'],
            'telefone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            ...($empresa ? [
                'nome_loja' => ['required', 'string', 'max:120'],
                'tipo' => ['required', Rule::in(['barbearia', 'salao'])],
                'slug' => $this->regrasSlug(),
            ] : []),
        ]);

        $user = DB::transaction(function () use ($dados, $empresa) {
            $user = new User(Arr::only($dados, ['name', 'email', 'telefone', 'password']));
            $user->papel = $empresa ? 'empresa' : 'cliente';
            $user->save();
            if ($empresa) {
                $loja = $user->loja()->create(['nome' => $dados['nome_loja'], 'tipo' => $dados['tipo'], 'slug' => $dados['slug'], 'telefone' => $dados['telefone']]);
                $loja->assinatura()->create();
            }

            return $user;
        });

        Auth::guard('dashcortes')->login($user);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json(['id' => $user->id], 201);
        }

        return $empresa ? redirect()->route('dashcortes.painel.assinatura', $user->loja) : $this->aposEntrar($loja);
    }

    public function slug(Request $request)
    {
        $request->validate(['slug' => $this->regrasSlug()]);

        return response()->json(['disponivel' => true]);
    }

    public function login(Request $request)
    {
        $loja = $this->lojaPublica($request);
        $dados = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::guard('dashcortes')->attempt([...$dados, $this->papel($loja)], $request->boolean('lembrar'))) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }
        $request->session()->regenerate();

        return $request->expectsJson() ? response()->noContent() : $this->aposEntrar($loja);
    }

    public function sair(Request $request, AcessoSuporteService $acessos)
    {
        if ($request->session()->has('dashcortes_acesso_suporte')) {
            $acessos->encerrar($request);

            return redirect()->route('dashcortes.admin.index')->with('status', 'Acesso temporário encerrado.');
        }

        $loja = $request->route('loja');
        Auth::guard('dashcortes')->logout();
        $request->session()->forget('dashcortes_acesso_suporte');
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return $loja ? redirect()->route('dashcortes.lojas.show', $loja) : redirect()->route('dashcortes.inicio');
    }

    public function esqueci(Request $request)
    {
        $loja = $this->lojaPublica($request);
        $dados = $request->validate(['email' => ['required', 'email']]);
        Password::broker('dashcortes')->sendResetLink([...$dados, $this->papel($loja)]);

        return back()->with('status', 'Se o e-mail estiver cadastrado, você receberá o link de recuperação.');
    }

    public function redefinir(Request $request)
    {
        $loja = $this->lojaPublica($request);
        $dados = $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $status = Password::broker('dashcortes')->reset([...$dados, $this->papel($loja)], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => str()->random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'O link de recuperação é inválido ou expirou.']);
        }

        return ($loja ? redirect()->route('dashcortes.lojas.login', $loja) : redirect()->route('dashcortes.login'))->with('status', 'Senha atualizada.');
    }

    public function mostrarPerfil(Request $request)
    {
        $usuario = $request->user();
        $loja = $usuario->papel === 'empresa' ? $usuario->loja : null;

        return view('dashcortes.perfil', ['usuario' => $usuario, 'loja' => $loja, 'secao' => 'perfil']);
    }

    public function perfil(Request $request)
    {
        abort_if($request->session()->has('dashcortes_acesso_suporte'), 403, 'A edição do perfil fica bloqueada durante o acesso temporário de suporte.');

        $request->user()->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('dashcortes_users')->ignore($request->user()->id)],
            'telefone' => ['required', 'string', 'max:20'],
        ]));

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Dados do perfil atualizados.');
    }

    public function alterarSenha(Request $request)
    {
        abort_if($request->session()->has('dashcortes_acesso_suporte'), 403, 'A troca de senha fica bloqueada durante o acesso temporário de suporte.');

        $dados = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'current_password.required' => 'Informe a senha atual.',
            'current_password.current_password' => 'A senha atual está incorreta.',
            'password.required' => 'Informe a nova senha.',
            'password.confirmed' => 'A confirmação precisa ser igual à nova senha.',
            'password.min' => 'A nova senha deve ter pelo menos 8 caracteres.',
        ]);

        $usuario = $request->user();
        $usuario->forceFill(['password' => $dados['password'], 'remember_token' => str()->random(60)])->save();
        Auth::guard('dashcortes')->login($usuario);

        return $request->expectsJson() ? response()->noContent() : back()->with('status', 'Senha atualizada.');
    }

    private function regrasSlug(): array
    {
        return ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            Rule::notIn(['login', 'logout', 'cadastro', 'conta', 'painel', 'admin', 'webhooks', 'storage', 'up', 'agendamentos', 'cobrancas', 'esqueci-senha', 'redefinir-senha', 'empresa', 'api', 'build']),
            Rule::unique('dashcortes_lojas', 'slug')];
    }

    private function lojaPublica(Request $request): ?LojaModel
    {
        $loja = $request->route('loja');
        abort_if($loja && ! $loja->estaDisponivel(), 404);

        return $loja;
    }

    private function papel(?LojaModel $loja): \Closure
    {
        return fn ($query) => $query->where('papel', $loja ? '=' : '!=', 'cliente');
    }

    private function aposEntrar(?LojaModel $loja)
    {
        if ($loja) {
            session()->forget('url.intended');

            return redirect()->route('dashcortes.lojas.show', $loja);
        }

        return redirect()->route('dashcortes.conta');
    }
}
