<article class="game">
    <div class="game-top"><strong>{{ $game->modality?->name ?? 'Modalidade a definir' }}</strong><span>{{ $game->status === 'in_progress' ? 'Em andamento' : ($showScore ? 'Encerrado' : 'Agendado') }}</span></div>
    <p class="game-category">{{ $game->modality?->category }} · {{ $game->education_level ?: $game->modality?->education_level }} @if($game->round_name) · {{ $game->round_name }} @endif</p>
    <div class="teams"><strong>{{ $game->homeRoom?->name ?? $game->room?->name ?? 'A definir' }}</strong><b class="score">{{ $showScore ? ($game->home_score ?? '—').' : '.($game->away_score ?? '—') : '×' }}</b><strong>{{ $game->awayRoom?->name ?? 'A definir' }}</strong></div>
    <div class="game-footer"><time>{{ $game->scheduled_at?->format('d/m/Y · H:i') ?? ($game->scheduled_date ? $game->scheduled_date->format('d/m/Y').' · '.($game->scheduled_time ? substr($game->scheduled_time, 0, 5) : 'Horário a definir') : 'Data a definir') }}</time><span>{{ $game->location ?: 'Local a definir' }}</span></div>
</article>
