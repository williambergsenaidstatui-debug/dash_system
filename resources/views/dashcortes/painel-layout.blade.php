<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Painel · '.($loja?->nome ?? 'DashCortes'))</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('dashcortes-assets/logo-d7.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('dashcortes.partials.painel-assets')
    @stack('estilos')
</head>
<body>
    @include('dashcortes.partials.acesso-suporte')
    @php
        $navegacao = [
            'visao' => ['▤', 'Visão geral'],
            'vitrine' => ['◇', 'Vitrine da loja'],
            'horarios' => ['◷', 'Horários'],
            'servicos' => ['✂', 'Serviços'],
            'equipe' => ['♙', 'Equipe'],
            'pagamentos' => ['▱', 'Pagamentos'],
            'suporte' => ['◇', 'Suporte'],
            'perfil' => ['⚙', 'Meu perfil'],
        ];
        $disponivel = $loja?->estaDisponivel();
        $inicioPainel = $loja ? route('dashcortes.painel.index', $loja) : route('dashcortes.conta');
    @endphp
    <aside class="sidebar" id="menu-painel" aria-label="Navegação principal">
        <a class="marca" href="{{ $inicioPainel }}"><img src="{{ asset('dashcortes-assets/logo-d7.png') }}" alt="" width="35" height="35"> DashCortes</a>
        @include('dashcortes.partials.painel-fechar-menu')
        @if($loja)
            <nav class="navegacao" aria-label="Painel da loja">
                @foreach($navegacao as $chave => [$icone, $rotulo])
                    @continue(in_array($chave, ['perfil', 'suporte'], true))
                    <a href="{{ $chave === 'visao' ? route('dashcortes.painel.index', $loja) : route('dashcortes.painel.gestao', [$loja, $chave]) }}" @if($secao === $chave) aria-current="page" @endif>
                        <span aria-hidden="true">{{ $icone }}</span> {{ $rotulo }}
                    </a>
                @endforeach
            </nav>
        @endif
        <nav class="navegacao conta" aria-label="Conta">
            @if($loja)
                <a href="{{ route('dashcortes.painel.assinatura', $loja) }}"><span aria-hidden="true">▱</span> Minha assinatura</a>
                <a href="{{ route('dashcortes.painel.chamados', $loja) }}" @if($secao === 'suporte') aria-current="page" @endif><span aria-hidden="true">◇</span> Suporte</a>
            @else
                <a href="{{ route('dashcortes.conta') }}"><span aria-hidden="true">▤</span> Minha conta</a>
            @endif
            <a href="{{ route('dashcortes.perfil') }}" @if($secao === 'perfil') aria-current="page" @endif><span aria-hidden="true">⚙</span> Meu perfil</a>
            <form method="post" action="{{ route('dashcortes.logout') }}">
                @csrf
                <button><span aria-hidden="true">↪</span> Sair</button>
            </form>
        </nav>
    </aside>
    <div class="sidebar-fundo" data-menu-fechar aria-hidden="true" hidden></div>

    <main class="painel" id="conteudo">
        @include('dashcortes.partials.painel-barra-mobile')
        <header class="cabecalho">
            <div>
                <p class="identificacao">{{ $loja?->nome ?? 'DashCortes' }}</p>
                <h1>{{ $navegacao[$secao][1] }}</h1>
            </div>
            @if($disponivel)
                <a class="botao secundario" href="{{ route('dashcortes.lojas.show', $loja) }}">Abrir vitrine <span aria-hidden="true">↗</span></a>
            @endif
        </header>
        @if(session('status')) <p class="alerta sucesso" role="status">{{ session('status') }}</p> @endif
        @if($errors->any())
            <div class="alerta erro" role="alert">
                <strong>Confira os dados para salvar.</strong>
                <ul>@foreach($errors->all() as $erro) <li>{{ $erro }}</li> @endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
