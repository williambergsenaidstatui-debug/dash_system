<?php

use App\DashCortes\Http\Controllers\AdminController;
use App\DashCortes\Http\Controllers\AgendamentoController;
use App\DashCortes\Http\Controllers\CobrancaController;
use App\DashCortes\Http\Controllers\ContaController;
use App\DashCortes\Http\Controllers\PainelController;
use App\DashCortes\Http\Middleware\ExigirAssinatura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    abort_if($request->user()?->papel === 'cliente', 404);

    return view('dashcortes.inicio');
})->name('inicio');
Route::view('/legal/privacidade', 'dashcortes.legal.privacidade')->name('privacidade');
Route::view('/legal/termos', 'dashcortes.legal.termos')->name('termos');
Route::post('/webhooks/asaas', [CobrancaController::class, 'webhook']);
Route::get('/empresa/endereco', [ContaController::class, 'slug'])->middleware('throttle:60,1')->name('empresa.slug');

Route::middleware('guest:dashcortes')->group(function () {
    Route::view('/login', 'dashcortes.empresa-login')->name('login');
    Route::post('/login', [ContaController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::view('/empresa/cadastro', 'dashcortes.empresa-cadastro')->name('empresa.cadastro');
    Route::post('/empresa/cadastro', [ContaController::class, 'cadastro'])->defaults('empresa', true)->middleware('throttle:5,1')->name('empresa.cadastro.store');
    Route::get('/esqueci-senha', fn () => view('dashcortes.auth', ['modo' => 'esqueci']))->name('password.request');
    Route::post('/esqueci-senha', [ContaController::class, 'esqueci'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/redefinir-senha/{token}', fn (Request $request, string $token) => view('dashcortes.auth', ['modo' => 'redefinir', 'token' => $token, 'email' => $request->query('email')]))->name('password.reset');
    Route::post('/redefinir-senha', [ContaController::class, 'redefinir'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth:dashcortes')->group(function () {
    Route::post('/acesso-suporte/encerrar', function (Request $request, \App\DashCortes\Services\AcessoSuporteService $acessos) {
        abort_unless($request->session()->has('dashcortes_acesso_suporte'), 404);
        $acessos->encerrar($request);

        return redirect()->route('dashcortes.admin.index')->with('status', 'Acesso temporário encerrado.');
    })->name('acesso-suporte.encerrar');

    Route::post('/logout', [ContaController::class, 'sair'])->middleware('can:dashcortes.equipe')->name('logout');
    Route::get('/conta', function (Request $request) {
        return match ($request->user()->papel) {
            'empresa' => redirect()->route('dashcortes.painel.index', $request->user()->loja),
            'admin', 'suporte' => redirect()->route('dashcortes.admin.index'),
            default => abort(404),
        };
    })->middleware('can:dashcortes.equipe')->name('conta');
    Route::get('/conta/perfil', [ContaController::class, 'mostrarPerfil'])->middleware('can:dashcortes.equipe')->name('perfil');
    Route::patch('/conta/perfil', [ContaController::class, 'perfil'])->middleware('can:dashcortes.equipe')->name('perfil.update');
    Route::put('/conta/perfil/senha', [ContaController::class, 'alterarSenha'])->middleware(['can:dashcortes.equipe', 'throttle:10,1'])->name('perfil.senha');

    Route::prefix('painel/{loja}')->name('painel.')->middleware(['can:dashcortes.gerenciar-loja,loja', ExigirAssinatura::class])->group(function () {
        Route::get('/', [PainelController::class, 'index'])->name('index');
        Route::get('/gestao/{secao}', [PainelController::class, 'gestao'])->whereIn('secao', ['vitrine', 'horarios', 'servicos', 'equipe', 'pagamentos'])->name('gestao');
        Route::patch('/loja', [PainelController::class, 'atualizarLoja'])->name('loja');
        Route::put('/preferencia-pagamento', [PainelController::class, 'preferenciaPagamento'])->name('preferencia-pagamento');
        Route::put('/pagamentos/asaas', [PainelController::class, 'conectarAsaas'])->middleware('throttle:5,1')->name('asaas.conectar');
        Route::put('/horarios', [PainelController::class, 'horarios'])->name('horarios');
        Route::get('/servicos', [PainelController::class, 'servicos'])->name('servicos');
        Route::post('/servicos', [PainelController::class, 'salvarServico'])->name('servicos.store');
        Route::put('/servicos/{servico}', [PainelController::class, 'salvarServico'])->whereNumber('servico')->name('servicos.update');
        Route::get('/profissionais', [PainelController::class, 'profissionais'])->name('profissionais');
        Route::post('/profissionais', [PainelController::class, 'salvarProfissional'])->name('profissionais.store');
        Route::put('/profissionais/{profissional}', [PainelController::class, 'salvarProfissional'])->whereNumber('profissional')->name('profissionais.update');
        Route::put('/profissionais/{profissional}/horarios', [PainelController::class, 'horariosProfissional'])->whereNumber('profissional')->name('profissionais.horarios');
        Route::post('/profissionais/{profissional}/bloqueios', [PainelController::class, 'bloquear'])->whereNumber('profissional')->name('bloqueios.store');
        Route::delete('/profissionais/{profissional}/bloqueios/{bloqueio}', [PainelController::class, 'desbloquear'])->whereNumber(['profissional', 'bloqueio'])->name('bloqueios.destroy');
        Route::get('/agenda', [PainelController::class, 'agenda'])->name('agenda');
        Route::patch('/agenda/{agendamento}', [PainelController::class, 'atendimento'])->whereNumber('agendamento')->name('agenda.atendimento');
        Route::get('/clientes', [PainelController::class, 'clientes'])->name('clientes');
        Route::get('/pagamentos', [CobrancaController::class, 'pagamentos'])->name('pagamentos');
        Route::get('/assinatura', [CobrancaController::class, 'assinatura'])->withoutMiddleware(ExigirAssinatura::class)->name('assinatura');
        Route::post('/assinatura', [CobrancaController::class, 'mensalidade'])->withoutMiddleware(ExigirAssinatura::class)->middleware('throttle:10,1')->name('assinatura.pagar');
        Route::delete('/assinatura', [CobrancaController::class, 'cancelarAssinatura'])->name('assinatura.cancelar');
    });

    Route::prefix('painel/{loja}')->name('painel.')->middleware('can:dashcortes.gerenciar-loja,loja')->group(function () {
        Route::get('/suporte', [AdminController::class, 'chamados'])->name('chamados');
        Route::post('/suporte', [AdminController::class, 'abrirChamado'])->name('chamados.store');
        Route::get('/suporte/{chamado}', [AdminController::class, 'chamadoLoja'])->whereNumber('chamado')->name('chamados.show');
        Route::post('/suporte/{chamado}/mensagens', [AdminController::class, 'mensagemLoja'])->whereNumber('chamado')->name('chamados.mensagem');
    });

    Route::prefix('admin')->name('admin.')->middleware('can:dashcortes.atender-suporte')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/lojas/{loja}', [AdminController::class, 'loja'])->name('lojas.show');
        Route::get('/suporte', [AdminController::class, 'chamados'])->name('chamados');
        Route::get('/suporte/{chamado}', [AdminController::class, 'chamado'])->whereNumber('chamado')->name('chamados.show');
        Route::patch('/suporte/{chamado}', [AdminController::class, 'responder'])->whereNumber('chamado')->name('chamados.responder');
        Route::middleware('can:dashcortes.administrar')->group(function () {
            Route::post('/lojas/{loja}/assinatura', [AdminController::class, 'liberarAssinatura'])->name('lojas.assinatura');
            Route::post('/lojas/{loja}/acesso-temporario', [AdminController::class, 'acessoTemporario'])->name('lojas.acesso-temporario');
            Route::patch('/lojas/{loja}', [AdminController::class, 'situacao'])->name('lojas.situacao');
            Route::patch('/equipe/{user}', [AdminController::class, 'equipe'])->whereNumber('user')->name('equipe');
            Route::get('/historico', [AdminController::class, 'historico'])->name('historico');
            Route::get('/mensalidade', [AdminController::class, 'mensalidade'])->name('mensalidade');
            Route::patch('/mensalidade', [AdminController::class, 'reajustarMensalidade'])->name('mensalidade.update');
            Route::get('/integracoes', [AdminController::class, 'integracoes'])->name('integracoes');
        });
    });
});

Route::prefix('{loja}')->where(['loja' => '[a-z0-9]+(?:-[a-z0-9]+)*'])->name('lojas.')->scopeBindings()->group(function () {
    Route::get('/', [AgendamentoController::class, 'loja'])->name('show');
    Route::get('/portfolio', [AgendamentoController::class, 'portfolio'])->name('portfolio');
    Route::get('/fotos/{foto}', [AgendamentoController::class, 'foto'])->where('foto', '[a-zA-Z0-9]{40}\.(jpg|jpeg|png|webp)')->name('foto');
    Route::get('/disponibilidade', [AgendamentoController::class, 'disponibilidade'])->middleware('throttle:60,1')->name('disponibilidade');

    Route::middleware('guest:dashcortes')->group(function () {
        Route::get('/entrar', [ContaController::class, 'formularioLoja'])->defaults('modo', 'login')->name('login');
        Route::post('/entrar', [ContaController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
        Route::get('/cadastro', [ContaController::class, 'formularioLoja'])->defaults('modo', 'cadastro')->name('cadastro');
        Route::post('/cadastro', [ContaController::class, 'cadastro'])->middleware('throttle:5,1')->name('cadastro.store');
        Route::get('/esqueci-senha', [ContaController::class, 'formularioLoja'])->defaults('modo', 'esqueci')->name('password.request');
        Route::post('/esqueci-senha', [ContaController::class, 'esqueci'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/redefinir-senha/{token}', [ContaController::class, 'formularioLoja'])->defaults('modo', 'redefinir')->name('password.reset');
        Route::post('/redefinir-senha', [ContaController::class, 'redefinir'])->middleware('throttle:5,1')->name('password.update');
    });

    Route::middleware('auth:dashcortes')->group(function () {
        Route::post('/sair', [ContaController::class, 'sair'])->name('logout');
        Route::post('/agendar', [AgendamentoController::class, 'reservar'])->middleware('throttle:20,1')->name('agendar');
        Route::get('/agendamentos', [AgendamentoController::class, 'index'])->name('agendamentos.index');
        Route::get('/agendamentos/{agendamento}', [AgendamentoController::class, 'show'])->whereNumber('agendamento')->name('agendamentos.show');
        Route::get('/agendamentos/{agendamento}/calendario', [AgendamentoController::class, 'calendario'])->whereNumber('agendamento')->name('agendamentos.calendario');
        Route::patch('/agendamentos/{agendamento}', [AgendamentoController::class, 'alterar'])->whereNumber('agendamento')->name('agendamentos.alterar');
        Route::delete('/agendamentos/{agendamento}', [AgendamentoController::class, 'cancelar'])->whereNumber('agendamento')->name('agendamentos.cancelar');
        Route::post('/agendamentos/{agendamento}/pagar', [CobrancaController::class, 'pagar'])->whereNumber('agendamento')->middleware('throttle:10,1')->name('agendamentos.pagar');
        Route::get('/cobrancas/{cobranca}', [CobrancaController::class, 'show'])->whereNumber('cobranca')->name('cobrancas.show');
    });
});
