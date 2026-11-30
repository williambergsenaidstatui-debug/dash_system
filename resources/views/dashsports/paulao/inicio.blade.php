<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dash Esporte</title>
    <link rel="icon" href="{{ asset('dashsports-assets/dashesporte.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('dashsports.partials.app-styles')
</head>
<body class="bg-app">

<nav class="navbar navbar-expand-lg app-navbar">
    <div class="container py-3">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashsports.paulao.inicio') }}">
            <img src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte">
            <span>Dash Esporte</span>
        </a>
        <div class="ms-auto d-flex align-items-center gap-3 text-muted small text-uppercase">
            <span>Temporada 2026</span>
        </div>
    </div>
</nav>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-xl-8 col-lg-9">
            <div class="card app-card hero-card p-4 p-lg-5">
                <div class="mb-4 text-center">
                    <span class="app-kicker">Portal esportivo</span>
                </div>
                <h1 class="page-title display-5 fw-bold mb-3 text-center">Dash Esporte</h1>
                <p class="text-muted lead text-center mb-4">Uma plataforma moderna para acompanhar jogos escolares, organizar equipes e conectar professores e alunos em uma experiência visual consistente.</p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="{{ $dashboardRoute }}" class="btn app-btn-primary btn-lg">{{ $dashboardLabel }}</a>
                </div>
            </div>
        </div>
    </div>

    <section class="mt-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <span class="app-kicker mb-2">Valores</span>
                <h2 class="section-title mb-0">Valores que movem o esporte</h2>
            </div>
            <p class="text-muted mb-0">O Dash Esporte valoriza competição, convivência e desenvolvimento humano dentro dos Jogos Escolares.</p>
        </div>

        @php($values = [
            ['icon' => '🤝', 'title' => 'Respeito', 'text' => 'Valorizar colegas, adversários e cada trajetória.'],
            ['icon' => '🫂', 'title' => 'União', 'text' => 'Fortalecer vínculos entre salas, professores e alunos.'],
            ['icon' => '💪', 'title' => 'Superação', 'text' => 'Aprender com desafios, vitórias e derrotas.'],
            ['icon' => '🏅', 'title' => 'Espírito esportivo', 'text' => 'Competir com ética, alegria e responsabilidade.'],
        ])

        <div class="row g-4">
            @foreach($values as $value)
                <div class="col-sm-6 col-lg-3">
                    <div class="card value-card p-4 text-center">
                        <div class="fs-1 mb-2">{{ $value['icon'] }}</div>
                        <h5 class="fw-bold">{{ $value['title'] }}</h5>
                        <p class="text-muted small mb-0">{{ $value['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="row justify-content-center mt-5">
        <div class="col-lg-10">
            <div class="card app-card-soft p-4">
                <h2 class="section-title mb-3">Design consistente</h2>
                <p class="text-muted mb-0">Esta página segue o mesmo padrão visual das demais páginas do sistema, usando cores suaves, bordas arredondadas e tipografia uniforme.</p>
            </div>
        </div>
    </section>
</main>

<footer class="py-4 app-footer text-center">
    <div class="container">
        <span>Desenvolvido por</span>
        <a href="https://brasildash.com.br/" target="_blank" rel="noopener noreferrer">Brasil Dash</a>
    </div>
</footer>

</body>
</html>
