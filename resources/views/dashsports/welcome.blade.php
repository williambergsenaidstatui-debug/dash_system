<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dash Esporte | Jogos Escolares</title>
    <link rel="canonical" href="{{ route('dashsports.home') }}">
    <meta name="description" content="Uma plataforma moderna para organizar jogos escolares com foco em valores, respeito, inclusão e convivência.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="{{ asset('dashsports-assets/dashesporte.png') }}">
    @include('dashsports.partials.app-styles')
</head>
<body class="bg-app">
<nav class="navbar navbar-expand-lg app-navbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ route('dashsports.home') }}">
            <img src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte" height="42">
            <span>Dash Esporte</span>
        </a>
        <div class="d-flex gap-2">
            <a href="{{ route('dashsports.teacher.login') }}" class="btn btn-outline-danger btn-sm">Login professor</a>
            <a href="{{ route('dashsports.student.login') }}" class="btn btn-outline-secondary btn-sm">Login aluno</a>
        </div>
    </div>
</nav>

<header class="py-5 py-lg-6">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="card hero-card p-4 p-lg-5">
                    <span class="app-kicker mb-3">Portal esportivo</span>
                    <h1 class="display-5 fw-bold mb-3">Mais do que competir, juntos aprendemos, respeitamos e evoluímos através do esporte.</h1>
                    <p class="lead text-muted mb-4">Uma experiência moderna para organizar modalidades, agendar partidas e acompanhar rankings com foco em valores, inclusão e convivência.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('dashsports.public.dashboard') }}" class="btn app-btn-primary btn-lg">Acompanhar interclasse</a>
                        <a href="#como-funciona" class="btn btn-outline-danger btn-lg">Conheça os Jogos</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card hero-card p-4">
                    <h3 class="section-title mb-3">Nossa missão</h3>
                    <p class="text-muted">Os jogos escolares são um espaço para incentivar a prática esportiva, promover integração entre as turmas, fortalecer o trabalho em equipe e cultivar amizade, saúde e respeito às diferenças.</p>
                </div>
            </div>
        </div>
    </div>
</header>

<section class="py-4">
    <div class="container">
        <h2 class="section-title mb-4">Valores que movem o esporte</h2>
        <div class="row g-4">
            @php($values = [
                ['icon' => '🤝', 'title' => 'Respeito', 'text' => 'Valorizar cada pessoa e cada percurso.'],
                ['icon' => '🫂', 'title' => 'União', 'text' => 'Fortalecer a convivência entre as turmas.'],
                ['icon' => '💪', 'title' => 'Superação', 'text' => 'Aprender a enfrentar desafios com dedicação.'],
                ['icon' => '⚽', 'title' => 'Trabalho em equipe', 'text' => 'Cuidar do coletivo com responsabilidade.'],
                ['icon' => '😊', 'title' => 'Diversão', 'text' => 'Transformar o esporte em alegria e pertencimento.'],
                ['icon' => '❤️', 'title' => 'Inclusão', 'text' => 'Garantir espaço para todos participarem.'],
                ['icon' => '🏅', 'title' => 'Espírito esportivo', 'text' => 'Competir com ética e amizade.'],
                ['icon' => '🌎', 'title' => 'Convivência', 'text' => 'Construir relações mais saudáveis e respeitosas.'],
            ])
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
    </div>
</section>

<section id="como-funciona" class="py-5">
    <div class="container">
        <h2 class="section-title mb-4">Como funcionam os jogos</h2>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card hero-card p-4 h-100">
                    <h5>1. Organização</h5>
                    <p class="text-muted mb-0">Os professores criam as modalidades e definem os participantes.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card hero-card p-4 h-100">
                    <h5>2. Participação</h5>
                    <p class="text-muted mb-0">As turmas entram conforme a categoria e o nível escolar.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card hero-card p-4 h-100">
                    <h5>3. Agendamento</h5>
                    <p class="text-muted mb-0">As partidas são organizadas e registradas no sistema.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card hero-card p-4 h-100">
                    <h5>4. Classificação</h5>
                    <p class="text-muted mb-0">Resultados atualizam automaticamente a pontuação e o ranking.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="card hero-card p-4 p-lg-5 text-center">
            <h2 class="section-title mb-3">O verdadeiro vencedor é quem participa com dedicação, respeita seus adversários e transforma o esporte em aprendizado, amizade e alegria.</h2>
            <p class="text-muted mb-0">O Dash Esporte reforça que a competição é parte da experiência, mas o que realmente permanece é o valor humano construído ao longo do caminho.</p>
        </div>
    </div>
</section>

<footer class="py-4 border-top app-footer mt-5">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 text-muted small">
        <div>SESI-024 · 2026</div>
        <div>Créditos: Dash Esporte</div>
        <div class="d-flex gap-3">
            <a href="{{ route('dashsports.home') }}" class="text-decoration-none">Início</a>
        </div>
    </div>
</footer>
</body>
</html>
