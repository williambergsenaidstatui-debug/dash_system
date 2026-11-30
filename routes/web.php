<?php

use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ServiceController;
use App\Models\Service;
use App\Http\Controllers\ContatoController;
use App\Http\Controllers\Pagamentos\CheckoutController;
use App\Http\Controllers\Pagamentos\OrderController;
use App\Http\Controllers\ProfileController;
use App\Models\Project;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

$buildSitemap = function (): Sitemap {
    $appUrl = rtrim(config('app.url'), '/');

    $sitemap = app()->bound(Sitemap::class) ? app(Sitemap::class) : Sitemap::create();

    return $sitemap
        ->add(Url::create($appUrl))
        ->add(Url::create($appUrl.'/portifolio'))
        ->add(Url::create($appUrl.'/sobre'))
        ->add(Url::create($appUrl.'/servicos'))
        ->add(Url::create($appUrl.'/contato'))
        ->add(Url::create($appUrl.'/diagnostico'))
        ->add(Url::create($appUrl.'/dashsports'));
};

Route::get('/', function () {
    return view('inicio');
})->name('inicio');

Route::get('/portifolio', function () {
    return view('portifolio');
})->name('portfolio');

// Página temporariamente desativada; view e cadastro preservados para reativação.
Route::redirect('/projetos', '/servicos', 302)->name('projetos');

Route::get('/sobre', function () {
    return view('sobre');
})->name('sobre');

Route::get('/servicos', function () {
    return view('servicos', ['services' => Service::published()->orderBy('sort_order')->orderBy('id')->get(), 'projects' => Project::published()->orderBy('sort_order')->orderByDesc('updated_at')->get()]);
})->name('servicos');

Route::get('/contato', function () {
    return view('contato');
})->name('contato');

Route::post('/contato', [ContatoController::class, 'enviar'])->name('contato.enviar');

Route::get('/diagnostico', function () {
    return view('diagnostico');
})->name('diagnostico');

Route::prefix('pagamentos')->name('pagamentos.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Pagamentos\ProductController::class, 'index'])->name('products.index');
    Route::get('/checkout', fn () => redirect()->route('pagamentos.products.index'));
    Route::get('/products/{product}/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::middleware(['auth', 'can:manage-products'])->prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Pagamentos\Dashboard\ProductController::class, 'index'])->name('index');
        Route::resource('products', \App\Http\Controllers\Pagamentos\Dashboard\ProductController::class)->only(['create', 'store', 'edit', 'update']);
    });
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pedidos/{pedido}', [OrderController::class, 'show'])->name('pedidos.show');
});

Route::get('/inicio', function () {
    return view('inicio');
})->name('inicio.alias');

Route::middleware(['auth', 'can:access-dashboard'])->group(function () {
    Route::get('/dashboard', [ProjectController::class, 'index'])->name('dashboard');
    Route::resource('admin/services', ServiceController::class)->except(['show'])->names('admin.services');
    Route::resource('admin/projects', ProjectController::class)
        ->except(['index', 'show'])
        ->names('admin.projects');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/sitemap.xml', function () use ($buildSitemap) {
    return $buildSitemap();
})->name('sitemap');

Route::get('/gerar-sitemap', function () use ($buildSitemap) {
    $buildSitemap()->writeToFile(public_path('sitemap.xml'));

    return 'Sitemap gerado com sucesso em /sitemap.xml!';
})->middleware(['auth', 'can:access-dashboard']);

require __DIR__.'/auth.php';

Route::prefix('dashcortes')->name('dashcortes.')
    ->middleware([
        \App\DashCortes\Http\Middleware\ContextoDashCortes::class,
        \App\DashCortes\Http\Middleware\ControlarAcessoSuporte::class,
    ])->group(__DIR__.'/dashcortes.php');

Route::prefix('dashsports')->name('dashsports.')->group(__DIR__.'/dashsports.php');
