@php($cores = $loja->coresDaVitrine())
<!doctype html>
<html lang="pt-BR" @if($cores->personalizada()) data-tema-personalizado style="{{ $cores->css() }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $cores->fundo }}">
    <title>@yield('title', $loja->nome)</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/storefront/loja.css') }}?v={{ filemtime(public_path('dashcortes-assets/storefront/loja.css')) }}">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/storefront/mobile-deco.css') }}?v={{ filemtime(public_path('dashcortes-assets/storefront/mobile-deco.css')) }}">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/storefront/desktop-deco.css') }}?v={{ filemtime(public_path('dashcortes-assets/storefront/desktop-deco.css')) }}">
    <script src="{{ asset('dashcortes-assets/storefront/navegacao.js') }}?v={{ filemtime(public_path('dashcortes-assets/storefront/navegacao.js')) }}" defer></script>
    @stack('scripts')
</head>
<body>
@include('dashcortes.partials.acesso-suporte')
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('dashcortes.lojas.show', $loja) }}">
            @if($loja->imagem)<img class="brand-mark" src="{{ $loja->imagem }}" alt="" width="38" height="38">@endif
            <span>{{ $loja->nome }}</span>
        </a>
        <details class="store-menu" open>
        <summary aria-label="Menu da loja"><span class="menu-lines" aria-hidden="true"></span></summary>
        <nav aria-label="Navegação principal">
            @if(request()->routeIs('dashcortes.lojas.show', 'dashcortes.lojas.portfolio'))
                <a class="nav-link" href="{{ route('dashcortes.lojas.show', $loja) }}#servicos">Serviços</a>
                @if($loja->profissionais->isNotEmpty())
                    <a class="nav-link nav-team" href="{{ route('dashcortes.lojas.show', $loja) }}#equipe-completa">Equipe</a>
                @endif
                @if($loja->fotosDaGaleria())
                    <a class="nav-link" href="{{ route('dashcortes.lojas.portfolio', $loja) }}" @if(request()->routeIs('dashcortes.lojas.portfolio')) aria-current="page" @endif>Portfólio</a>
                @endif
            @endif
            @guest
                <a class="button button-outline button-small" href="{{ route('dashcortes.lojas.login', $loja) }}">Entrar</a>
            @else
                @can('dashcortes.cliente')
                    <a class="nav-link" href="{{ route('dashcortes.lojas.agendamentos.index', $loja) }}">Minhas reservas</a>
                    <form method="post" action="{{ route('dashcortes.lojas.logout', $loja) }}">@csrf <button type="submit" class="button button-outline button-small">Sair</button></form>
                @else
                    @can('dashcortes.gerenciar-loja', $loja)
                        <a class="button button-outline button-small" href="{{ route('dashcortes.painel.index', $loja) }}">Meu painel</a>
                    @endcan
                @endcan
            @endguest
        </nav>
        </details>
    </div>
</header>
<main id="conteudo">
    @if(session('status') || $errors->any())
        <div class="container flash">
            @if(session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
            @if($errors->any())
                <ul class="notice notice-error" role="alert">
                    @foreach($errors->all() as $erro) <li>{{ $erro }}</li> @endforeach
                </ul>
            @endif
        </div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="container footer-inner"><span>{{ $loja->nome }}</span><span>Agendamento por <strong>DashCortes</strong></span><span><a href="{{ route('dashcortes.privacidade') }}">Privacidade</a> · <a href="{{ route('dashcortes.termos') }}">Termos</a></span></div>
</footer>
</body>
</html>
