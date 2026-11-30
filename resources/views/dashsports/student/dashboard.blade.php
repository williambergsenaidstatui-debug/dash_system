<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Aluno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script defer src="{{ asset('dashsports-assets/live.js') }}"></script>
    @include('dashsports.partials.app-styles')
</head>
<body class="bg-app">
<nav class="navbar navbar-expand-lg app-navbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashsports.student.dashboard') }}">
            <img src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte" height="32">
            <span>Painel do Aluno</span>
        </a>
        <div class="ms-auto d-flex align-items-center gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm position-relative" data-bs-toggle="dropdown" type="button">
                    <i class="bi bi-bell"></i>
                    <span id="notificationBadge" data-dashsports-live class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadNotifications > 0 ? '' : 'd-none' }}">{{ $unreadNotifications }}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-3" style="width: min(360px, 92vw);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Notificações</strong>
                        <form method="POST" action="{{ route('dashsports.student.notifications.clear') }}" data-delete-title="Limpar notificações?" data-delete-text="Todas as suas notificações serão removidas." data-delete-confirm="Sim, limpar">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-secondary">Limpar</button>
                        </form>
                    </div>
                    <div id="notificationList" data-dashsports-live>
                        @forelse($notifications as $notification)
                            <div class="border-bottom py-2">
                                <div class="fw-semibold">{{ $notification->title }}</div>
                                <div class="small text-muted">{{ $notification->message }}</div>
                                @unless($notification->is_read)
                                    <form method="POST" action="{{ route('dashsports.student.notifications.read', $notification) }}" class="mt-2">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Marcar como lida</button>
                                    </form>
                                @endunless
                            </div>
                        @empty
                            <div class="text-muted small">Nenhuma notificação.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <a href="{{ route('dashsports.student.profile') }}" class="btn btn-outline-danger btn-sm">Perfil esportivo</a>
            <form method="POST" action="{{ route('dashsports.logout') }}" class="d-inline">
                @csrf
                <button class="btn app-btn-primary btn-sm">Sair</button>
            </form>
        </div>
    </div>
</nav>
<div class="container py-4">
    <h2 class="page-title fw-bold mb-4">Bem-vindo, {{ $student->name }}</h2>
    @if($room)
        <div class="alert alert-info">Sala cadastrada: {{ $room->name }} ({{ $room->level }})</div>
    @else
        <div class="alert alert-warning">Você ainda não possui uma sala vinculada.</div>
    @endif
    <div class="row g-3" id="studentGamesAndRanking" data-dashsports-live>
        <div class="col-md-6">
            <div class="card app-card-soft h-100">
                <div class="card-body">
                    <h5 class="card-title">Próximos jogos</h5>
                    @forelse($games as $game)
                        <div class="dashboard-item mb-2">
                            <div class="fw-semibold">{{ $game->modality?->name ?? 'Modalidade' }}</div>
                            <small class="text-muted">{{ $game->homeRoom?->name ?? '—' }} x {{ $game->awayRoom?->name ?? '—' }}</small>
                            @if($game->tournament_id)
                                <div class="small text-muted">{{ $game->round_name }} · {{ $game->is_bye ? 'Avançou automaticamente sem adversário' : ($game->status === 'finalized' ? 'Resultado: '.$game->home_score.' x '.$game->away_score : 'Aguardando partida') }}</div>
                            @endif
                            <div class="small text-muted">{{ $game->scheduled_at ? $game->scheduled_at->format('d/m/Y H:i') : 'Sem data' }} · {{ $game->location ?: 'Local a definir' }}</div>
                        </div>
                    @empty
                        <p class="card-text">Consulte os confrontos da sua sala.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card app-card-soft h-100">
                <div class="card-body">
                    <h5 class="card-title">Ranking da sala</h5>
                    @forelse($roomStats as $stat)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>{{ $stat->modality?->name ?? 'Modalidade' }}</span>
                            <span class="text-muted">{{ $stat->points }} pts</span>
                        </div>
                    @empty
                        <p class="card-text">Acompanhe o histórico e a classificação.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@include('dashsports.partials.delete-confirmation')
</body>
</html>
