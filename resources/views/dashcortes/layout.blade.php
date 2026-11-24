<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DashCortes')</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    <style>
        :root { color-scheme: light; font: 100%/1.55 system-ui, sans-serif; color: #182237; background: #f6f8fb; }
        body { max-width: 66rem; margin: auto; padding: 1rem; }
        nav { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; margin-bottom: 2rem; }
        a { color: #17365d; }
        button { background: #17365d; color: white; cursor: pointer; border: 0; border-radius: .25rem; }
        input, select, button { font: inherit; padding: .5rem; }
        label { display: block; margin-block: .5rem; }
        fieldset, article { border: 1px solid #cdd5e0; border-radius: .4rem; margin-block: 1rem; padding: 1rem; }
        form { margin-block: 1rem; }
        nav form { margin: 0; }
        input:not([type=checkbox]), select { max-width: 100%; box-sizing: border-box; }
        .erro { color: #9a2020; }
        .subpage { max-width: 34rem; margin-inline: auto; }
        .card { padding: clamp(1rem, 4vw, 1.75rem); border: 1px solid #cdd5e0; border-radius: .75rem; background: white; overflow-wrap: anywhere; }
        .card h1 { margin: 0 0 .75rem; font-size: clamp(1.65rem, 6vw, 2.2rem); line-height: 1.2; }
        .form { display: grid; gap: .75rem; }
        .form label { display: grid; gap: .35rem; margin: 0; }
        .form input:not([type=checkbox], [type=hidden]), .form select { width: 100%; min-height: 46px; }
        nav :is(a,button), .form button { display: inline-flex; align-items: center; min-height: 44px; }
        .form button { justify-content: center; }
        @media (max-width: 600px) { nav { gap: .25rem .85rem; margin-bottom: 1rem; } }
    </style>
</head>
<body>
@include('dashcortes.partials.acesso-suporte')
<nav>
    <a href="{{ route('dashcortes.inicio') }}">DashCortes</a>
    @auth
        <a href="{{ route('dashcortes.conta') }}">Minha conta</a>
        <a href="{{ route('dashcortes.perfil') }}">Perfil</a>
        <form method="post" action="{{ route('dashcortes.logout') }}">@csrf <button>Sair</button></form>
    @else
        <a href="{{ route('dashcortes.login') }}">Entrar</a>
        <a href="{{ route('dashcortes.empresa.cadastro') }}">Criar minha página</a>
    @endauth
</nav>
<main>
    @if(session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if($errors->any())
        <ul class="erro" role="alert">
            @foreach($errors->all() as $erro) <li>{{ $erro }}</li> @endforeach
        </ul>
    @endif
    @yield('content')
</main>
</body>
</html>
