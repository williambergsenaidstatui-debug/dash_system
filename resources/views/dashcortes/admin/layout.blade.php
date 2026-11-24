<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Administração DashCortes</title>
    <link rel="icon" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    @include('dashcortes.partials.painel-assets', ['estilosPainel' => ['painel.css', 'admin.css']])
</head>
<body>
    @php($inicioPainel = route('dashcortes.admin.index'))
    <aside class="sidebar" id="menu-painel" aria-label="Navegação principal">
        <a class="marca" href="{{ $inicioPainel }}"><img src="{{ asset('dashcortes-assets/logo-d7.png') }}" width="35" height="35" alt=""> DashCortes</a>
        @include('dashcortes.partials.painel-fechar-menu')
        <nav class="navegacao" aria-label="Administração">
            <a href="{{ route('dashcortes.admin.index') }}" @if(request()->routeIs('dashcortes.admin.index', 'dashcortes.admin.lojas.*')) aria-current="page" @endif><span aria-hidden="true">▤</span> Estabelecimentos</a>
            <a href="{{ route('dashcortes.admin.chamados') }}" @if(request()->routeIs('dashcortes.admin.chamados*')) aria-current="page" @endif><span aria-hidden="true">◇</span> Chamados</a>
            @can('dashcortes.administrar')
                <a href="{{ route('dashcortes.admin.mensalidade') }}" @if(request()->routeIs('dashcortes.admin.mensalidade')) aria-current="page" @endif><span aria-hidden="true">$</span> Mensalidade</a>
                <a href="{{ route('dashcortes.admin.integracoes') }}" @if(request()->routeIs('dashcortes.admin.integracoes')) aria-current="page" @endif><span aria-hidden="true">⚙</span> Integrações</a>
            @endcan
        </nav>
        <nav class="navegacao conta" aria-label="Conta">
            <a href="{{ route('dashcortes.perfil') }}"><span aria-hidden="true">⚙</span> Meu perfil</a>
            <form method="post" action="{{ route('dashcortes.logout') }}">@csrf <button><span aria-hidden="true">↪</span> Sair</button></form>
        </nav>
    </aside>
    <div class="sidebar-fundo" data-menu-fechar aria-hidden="true" hidden></div>
    <main class="painel" id="conteudo">
        @include('dashcortes.partials.painel-barra-mobile')
        <header class="cabecalho">
            <div>
                <p class="identificacao">Administração</p>
                <h1>@yield('title')</h1>
            </div>
            @yield('acoes')
        </header>
        @if(session('status'))<p class="alerta sucesso" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())
            <div class="alerta erro" role="alert"><ul>@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
</body>
</html>
