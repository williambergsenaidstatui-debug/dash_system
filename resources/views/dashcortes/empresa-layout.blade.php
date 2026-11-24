<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · DashCortes</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/marketing/inicio.css') }}?v={{ filemtime(public_path('dashcortes-assets/marketing/inicio.css')) }}">
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/marketing/empresa.css') }}?v={{ filemtime(public_path('dashcortes-assets/marketing/empresa.css')) }}">
</head>
<body class="empresa-page">
@include('dashcortes.partials.acesso-suporte')
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="{{ route('dashcortes.inicio') }}"><img class="brand-icon" src="{{ asset('dashcortes-assets/logo-d7.png') }}" alt="" width="35" height="35"><span><em>Dash</em>Cortes</span></a>
        @guest
            @if(request()->routeIs('dashcortes.login'))
                <a class="login-link" href="{{ route('dashcortes.empresa.cadastro') }}">Criar minha página ↗</a>
            @else
                <a class="login-link" href="{{ route('dashcortes.login') }}">Já tenho conta</a>
            @endif
        @endguest
    </div>
</header>
<main class="wrap empresa-grid @yield('main-class')">
    <aside class="empresa-context">
        @yield('contexto')
    </aside>
    <section class="empresa-card">
        @if(session('status')) <p class="empresa-alert" role="status">{{ session('status') }}</p> @endif
        @if($errors->any())
            <ul class="empresa-alert" role="alert">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
        @endif
        @yield('content')
    </section>
</main>
</body>
</html>
