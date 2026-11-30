<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil Esportivo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script defer src="{{ asset('dashsports-assets/live.js') }}"></script>
    @include('dashsports.partials.app-styles')
</head>
<body class="bg-app">
<nav class="navbar navbar-expand-lg app-navbar">
    <div class="container">
        <a class="navbar-brand" href="{{ route('dashsports.student.dashboard') }}">Dash Esporte</a>
        <a href="{{ route('dashsports.student.dashboard') }}" class="btn btn-outline-secondary btn-sm">Voltar</a>
    </div>
</nav>

<main class="container py-4">
    <div class="card app-card mb-4">
        <div class="card-body">
            <span class="app-kicker">Perfil esportivo</span>
            <h1 class="page-title fw-bold mt-2">{{ $student->name }}</h1>
            <p class="text-muted mb-0">{{ $student->room?->name ?? 'Sem sala' }} · {{ $student->room?->level }}</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach($student->modalities as $modality)
            <div class="col-md-4">
                <div class="dashboard-item h-100">
                    <div class="fw-semibold">{{ $modality->name }}</div>
                    <div class="small text-muted">{{ $modality->category }} · {{ $modality->education_level }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card app-card-soft">
        <div class="card-body">
            <h5 class="mb-3">Estatísticas</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Modalidade</th>
                            <th>Jogos</th>
                            <th>Gols/Pontos</th>
                            <th>Média</th>
                            <th>Ranking</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stats as $stat)
                            <tr>
                                <td>{{ $stat->modality?->name }}</td>
                                <td>{{ $stat->games_played }}</td>
                                <td>{{ $stat->points }}</td>
                                <td>{{ number_format((float) $stat->average, 2, ',', '.') }}</td>
                                <td>{{ $rankPositions[$stat->modality_id] ?? '-' }}º</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted">Nenhuma estatística individual registrada ainda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
</body>
</html>
