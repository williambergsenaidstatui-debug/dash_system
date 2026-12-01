<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Aluno · Dash Esporte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('dashsports.partials.app-styles')
    <link rel="stylesheet" href="{{ asset('dashsports-assets/student-dashboard.css') }}?v={{ filemtime(public_path('dashsports-assets/student-dashboard.css')) }}">
    <script defer src="{{ asset('dashsports-assets/live.js') }}?v={{ filemtime(public_path('dashsports-assets/live.js')) }}"></script>
</head>
<body class="student-dashboard">
<a class="student-skip-link" href="#studentMain">Ir para o painel</a>
<header class="student-header">
    <nav class="student-container student-nav" aria-label="Navegação do aluno">
        <a class="student-brand" href="{{ route('dashsports.student.dashboard') }}">
            <img src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="Dash Esporte" width="42" height="42">
            <span>Dash<span class="brand-accent">Esporte</span><small>PORTAL DO ALUNO</small></span>
        </a>
        <a href="#overview" class="student-nav-current" aria-current="page">Visão geral</a>
        <div class="student-nav-actions">
            <div class="dropdown student-notifications">
                <button id="notificationToggle" class="student-icon-button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Abrir notificações" type="button">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <span id="notificationBadge" data-dashsports-live class="student-notification-badge {{ $unreadNotifications ? '' : 'd-none' }}">{{ $unreadNotifications }}<span class="visually-hidden"> não lidas</span></span>
                </button>
                <section class="dropdown-menu dropdown-menu-end student-notification-menu" aria-labelledby="notificationToggle">
                    <div class="student-notification-heading">
                        <h2>Notificações</h2>
                        <form method="POST" action="{{ route('dashsports.student.notifications.clear') }}" data-delete-title="Limpar notificações?" data-delete-text="Todas as suas notificações serão removidas." data-delete-confirm="Sim, limpar">
                            @csrf
                            @method('DELETE')
                            <button class="student-text-button">Limpar todas</button>
                        </form>
                    </div>
                    <div id="notificationList" data-dashsports-live class="student-notification-list">
                        @forelse($notifications as $notification)
                            <article class="student-notification {{ $notification->is_read ? '' : 'is-unread' }}">
                                <span class="notification-dot" aria-hidden="true"></span>
                                <div>
                                    <h3>{{ $notification->title }}</h3>
                                    <p>{{ $notification->message }}</p>
                                    <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d/m · H:i') }}</time>
                                    @unless($notification->is_read)
                                        <form method="POST" action="{{ route('dashsports.student.notifications.read', $notification) }}">
                                            @csrf
                                            <button class="student-text-button">Marcar como lida</button>
                                        </form>
                                    @endunless
                                </div>
                            </article>
                        @empty
                            <div class="student-empty"><i class="bi bi-bell-slash" aria-hidden="true"></i><strong>Tudo em dia!</strong><p>Os avisos sobre os jogos da sua sala aparecerão aqui.</p></div>
                        @endforelse
                    </div>
                    <p class="student-notification-footer">Últimas 8 notificações · avisos da sua sala</p>
                </section>
            </div>
            <a href="{{ route('dashsports.student.profile') }}" class="student-profile-link"><i class="bi bi-person-circle" aria-hidden="true"></i><span>Meu perfil</span></a>
            <form method="POST" action="{{ route('dashsports.logout') }}">@csrf<button class="student-logout" aria-label="Sair da conta"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Sair</span></button></form>
        </div>
    </nav>
</header>
<main id="studentMain" class="student-container student-main">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    <div class="student-page-heading" id="overview">
        <div><p class="student-eyebrow">SEU ESPORTE. SUA SALA. SUA TORCIDA.</p><h1>Olá, {{ \Illuminate\Support\Str::before($student->name, ' ') }}<span class="brand-accent">.</span></h1><p>Acompanhe cada conquista da sua turma.</p></div>
        <span class="student-live-label"><span aria-hidden="true"></span>Atualização automática · 15 s</span>
    </div>
    <div id="studentDashboardContent" data-dashsports-live data-dashsports-live-preserve>
    @if($room)
        <section class="student-hero" aria-labelledby="roomTitle">
            <div class="student-court" aria-hidden="true"></div>
            <div class="student-hero-copy"><span class="student-hero-label"><i class="bi bi-people" aria-hidden="true"></i> JUNTOS EM CADA DISPUTA</span><h2 id="roomTitle">{{ $room->name }}<span>Sua sala em jogo.</span></h2><p>{{ $room->level }} <span>·</span> {{ $modalityComparisons->count() }} {{ $modalityComparisons->count() === 1 ? 'modalidade' : 'modalidades' }} <span>·</span> {{ $activeTournaments }} {{ $activeTournaments === 1 ? 'campeonato em andamento' : 'campeonatos em andamento' }}</p><a href="#roomRanking">Ver classificação <i class="bi bi-arrow-down-right" aria-hidden="true"></i></a></div>
            <div class="student-next-highlight">
                <span class="student-hero-label">PRÓXIMO DESAFIO</span>
                @if($nextGame = $upcomingGames->first())
                    <strong>{{ $nextGame->modality?->name ?? 'Modalidade removida' }}</strong>
                    <p>{{ $nextGame->homeRoom?->name ?? 'A definir' }} <span>×</span> {{ $nextGame->awayRoom?->name ?? 'A definir' }}</p>
                    <small><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $nextGame->scheduled_at?->format('d/m · H:i') ?? 'Data a definir' }} <span>·</span> {{ $nextGame->round_name ?: 'Partida' }}</small>
                @else
                    <strong>A torcida continua.</strong><p>Nenhum jogo agendado no momento.</p><small>Os próximos confrontos aparecerão aqui.</small>
                @endif
            </div>
        </section>
        <section class="student-metrics" aria-label="Resumo da sala">
            <article class="student-metric"><div><span>Posição geral</span><i class="bi bi-trophy" aria-hidden="true"></i></div><strong>{{ $summary['position'] ? $summary['position'].'º' : '—' }}<small>/ {{ $standings->count() }}</small></strong><p>{{ $summary['position'] ? 'Entre as salas do seu nível' : 'Aguardando os primeiros resultados' }}</p></article>
            <article class="student-metric"><div><span>Pontos no ranking</span><i class="bi bi-stars" aria-hidden="true"></i></div><strong>{{ $summary['points'] }}<small>pts</small></strong><p>{{ $summary['placement_points'] }} de classificação · −{{ $summary['card_penalty'] }} por cartões</p></article>
            <article class="student-metric"><div><span>Vitórias da sala</span><i class="bi bi-flag" aria-hidden="true"></i></div><strong>{{ $summary['wins'] }}<small>/ {{ $summary['matches_played'] }} jogos</small></strong><p>{{ $summary['draws'] }} empates · {{ $summary['losses'] }} derrotas</p></article>
            <article class="student-metric"><div><span>Taxa de vitórias</span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></div><strong>{{ $summary['win_percentage'] !== null ? $summary['win_percentage'].'%' : '—' }}</strong><p>Vitórias ÷ partidas encerradas</p></article>
        </section>
        <div class="student-content-grid">
            <section class="student-panel student-performance" aria-labelledby="performanceTitle">
                <div class="student-panel-heading"><div><span class="student-eyebrow">DENTRO DE QUADRA</span><h2 id="performanceTitle">Desempenho por modalidade</h2><p>Taxa de vitórias da sua sala e das outras salas de {{ $room->level }}.</p></div><span class="student-panel-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span></div>
                <div class="student-chart-legend"><span><i class="legend-dot own"></i>{{ $room->name }} (sua sala)</span><span><i class="legend-dot others"></i>Outras salas</span></div>
                <div id="studentComparisonChart" class="student-comparison-chart" data-dashsports-preserve>
                    @forelse($modalityComparisons as $comparison)
                        <div class="student-comparison-row">
                            <div class="student-comparison-title"><div><strong>{{ $comparison['modality']->name }}</strong><small>{{ $comparison['modality']->category }} · {{ $comparison['matches_played'] }} jogos da sua sala</small></div><span>{{ $comparison['points'] }} pts</span></div>
                            <div class="student-bar-line"><span>Sua sala</span><div class="student-bar-track" aria-hidden="true"><div class="student-bar own" style="width: {{ $comparison['win_percentage'] ?? 0 }}%"></div></div><strong>{{ $comparison['win_percentage'] !== null ? $comparison['win_percentage'].'%' : '—' }}</strong></div>
                            <div class="student-bar-line"><span>Outras salas</span><div class="student-bar-track" aria-hidden="true"><div class="student-bar others" style="width: {{ $comparison['other_win_percentage'] ?? 0 }}%"></div></div><strong>{{ $comparison['other_win_percentage'] !== null ? $comparison['other_win_percentage'].'%' : '—' }}</strong></div>
                        </div>
                    @empty
                        <div class="student-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i><strong>Uma nova temporada vem aí</strong><p>Os comparativos aparecerão quando sua sala participar de uma modalidade.</p></div>
                    @endforelse
                </div>
                <p class="student-panel-note">Outras salas: vitórias somadas ÷ participações em jogos encerrados. “—” indica ausência de jogos. Avanços automáticos não entram no cálculo.</p>
            </section>
            <section class="student-panel" aria-labelledby="resultsTitle">
                <div class="student-panel-heading"><div><span class="student-eyebrow">CADA PARTIDA CONTA</span><h2 id="resultsTitle">Balanço da sala</h2><p>Todos os resultados registrados.</p></div></div>
                @php
                    $winAngle = $summary['matches_played'] ? $summary['wins'] / $summary['matches_played'] * 100 : 0;
                    $drawAngle = $summary['matches_played'] ? ($summary['wins'] + $summary['draws']) / $summary['matches_played'] * 100 : 0;
                @endphp
                <div class="student-donut {{ $summary['matches_played'] ? '' : 'is-empty' }}" style="--wins: {{ $winAngle }}%; --draws: {{ $drawAngle }}%" role="img" aria-label="{{ $summary['matches_played'] }} jogos: {{ $summary['wins'] }} vitórias, {{ $summary['draws'] }} empates e {{ $summary['losses'] }} derrotas"><div><strong>{{ $summary['matches_played'] }}</strong><span>jogos encerrados</span></div></div>
                <dl class="student-outcome-list"><div><dt><i class="legend-dot win"></i>Vitórias</dt><dd>{{ $summary['wins'] }}</dd></div><div><dt><i class="legend-dot draw"></i>Empates</dt><dd>{{ $summary['draws'] }}</dd></div><div><dt><i class="legend-dot loss"></i>Derrotas</dt><dd>{{ $summary['losses'] }}</dd></div></dl>
                <div class="student-insight"><i class="bi bi-info-circle" aria-hidden="true"></i><p>As vitórias aparecem após cada resultado. Os pontos de classificação entram ao encerrar o campeonato.</p></div>
            </section>
            <section id="roomRanking" class="student-panel" aria-labelledby="rankingTitle">
                <div class="student-panel-heading"><div><span class="student-eyebrow">DE OLHO NA CLASSIFICAÇÃO</span><h2 id="rankingTitle">Ranking das salas</h2><p>{{ $room->level }} · todas as modalidades</p></div><span class="student-soft-badge">{{ $standings->count() }} salas</span></div>
                <div id="studentRankingTable" class="student-table-scroll" role="region" aria-label="Classificação das salas" tabindex="0" data-dashsports-preserve>
                    <table class="student-ranking-table"><caption class="visually-hidden">Ranking por pontos, saldo, vitórias e placar a favor; salas empatadas compartilham a posição.</caption><thead><tr><th scope="col">Pos.</th><th scope="col">Sala</th><th scope="col"><abbr title="Jogos encerrados">J</abbr></th><th scope="col"><abbr title="Vitórias">V</abbr></th><th scope="col"><abbr title="Empates">E</abbr></th><th scope="col"><abbr title="Derrotas">D</abbr></th><th scope="col">Pontos</th></tr></thead><tbody>
                    @foreach($standings as $standing)
                        <tr class="{{ $standing['room']->id === $room->id ? 'is-own-room' : '' }}"><td><span class="student-rank-number {{ $standing['position'] === 1 ? 'is-first' : '' }}">{{ $standing['position'] ? $standing['position'].'º' : '—' }}</span></td><th scope="row">{{ $standing['room']->name }} @if($standing['room']->id === $room->id)<span class="student-you-label">SUA SALA</span>@endif</th><td>{{ $standing['matches_played'] }}</td><td>{{ $standing['wins'] }}</td><td>{{ $standing['draws'] }}</td><td>{{ $standing['losses'] }}</td><td><strong>{{ $standing['points'] }}</strong></td></tr>
                    @endforeach
                    </tbody></table>
                </div>
                <details id="studentRankingRules" class="student-ranking-rules" data-dashsports-preserve><summary id="studentRankingRulesToggle">Como funciona a pontuação?</summary><p>Ao encerrar o campeonato: 1º lugar recebe 10 pontos; 2º, 8; 3º, 6; 4º, 4; demais participantes, 2. Cartões em campeonatos descontam 3 pontos por amarelo e 5 por vermelho. Por isso, o total pode ser negativo.</p><p>Desempates: saldo de placar, vitórias e placar a favor, seguindo o ranking do professor. Uma vitória isolada não concede pontos de classificação.</p></details>
            </section>
            <section class="student-panel" aria-labelledby="upcomingTitle">
                <div class="student-panel-heading"><div><span class="student-eyebrow">PREPARE A TORCIDA</span><h2 id="upcomingTitle">Próximos jogos</h2><p>Seus próximos confrontos, em ordem de data.</p></div><span class="student-panel-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span></div>
                <div class="student-fixtures">
                    @forelse($upcomingGames as $game)
                        <article class="student-fixture"><div class="student-fixture-top"><strong>{{ $game->modality?->name ?? 'Modalidade removida' }}</strong><span>{{ $game->round_name ?: 'Partida' }}</span></div><p>{{ $game->homeRoom?->name ?? 'Adversário a definir' }} <span>×</span> {{ $game->awayRoom?->name ?? 'Adversário a definir' }}</p><div class="student-fixture-meta"><span><i class="bi bi-calendar3" aria-hidden="true"></i>{{ $game->scheduled_at?->format('d/m/Y · H:i') ?? 'Data a definir' }}</span><span><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $game->location ?: 'Local a definir' }}</span></div></article>
                    @empty
                        <div class="student-empty"><i class="bi bi-calendar-check" aria-hidden="true"></i><strong>Agenda em dia</strong><p>Quando um novo jogo for marcado para sua sala, ele aparecerá aqui.</p></div>
                    @endforelse
                </div>
            </section>
            <section class="student-panel student-recent-panel" aria-labelledby="recentTitle">
                <div class="student-panel-heading"><div><span class="student-eyebrow">O QUE ACONTECEU</span><h2 id="recentTitle">Últimos resultados</h2><p>As cinco partidas encerradas mais recentes da sua sala.</p></div><i class="bi bi-clock-history" aria-hidden="true"></i></div>
                <div class="student-recent-games">
                    @forelse($recentGames as $game)
                        @php
                            $ownScore = (int) ($game->home_room_id === $room->id ? $game->home_score : $game->away_score);
                            $opponentScore = (int) ($game->home_room_id === $room->id ? $game->away_score : $game->home_score);
                            $outcome = $game->winner_room_id ? ($game->winner_room_id === $room->id ? 'win' : 'loss') : ($ownScore > $opponentScore ? 'win' : ($ownScore < $opponentScore ? 'loss' : 'draw'));
                        @endphp
                        <article class="student-result"><div class="student-result-info"><span class="student-outcome-badge {{ $outcome }}">{{ ['win' => 'Vitória', 'draw' => 'Empate', 'loss' => 'Derrota'][$outcome] }}</span><strong>{{ $game->modality?->name ?? 'Modalidade removida' }}</strong><small>{{ $game->round_name ?: 'Partida' }} · {{ $game->scheduled_at?->format('d/m/Y') ?? 'Data não informada' }}</small></div><div class="student-scoreline"><span class="{{ $game->home_room_id === $room->id ? 'own-team' : '' }}">{{ $game->homeRoom?->name }}</span><strong>{{ $game->home_score }} <small>×</small> {{ $game->away_score }}</strong><span class="{{ $game->away_room_id === $room->id ? 'own-team' : '' }}">{{ $game->awayRoom?->name }}</span></div></article>
                    @empty
                        <div class="student-empty"><i class="bi bi-flag" aria-hidden="true"></i><strong>O primeiro apito ainda vem</strong><p>Os resultados aparecerão assim que o professor encerrar uma partida.</p></div>
                    @endforelse
                </div>
            </section>
        </div>
    @else
        <section class="student-panel student-empty student-no-room"><i class="bi bi-people" aria-hidden="true"></i><h2>Sua jornada começa com uma sala</h2><p>Você ainda não possui uma sala vinculada. Peça ao professor para concluir seu cadastro e liberar jogos, ranking e comparativos.</p><a class="btn app-btn-primary" href="{{ route('dashsports.student.profile') }}">Ver meu perfil esportivo</a></section>
    @endif
        <footer class="student-footer"><span>Dash Esporte <span>·</span> O jogo fica melhor quando todo mundo participa.</span><span>Dados consultados às <time datetime="{{ now()->toIso8601String() }}">{{ now()->format('H:i:s') }}</time></span></footer>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('dashsports.partials.delete-confirmation')
</body>
</html>
