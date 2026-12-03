<section id="chaveamentos" class="section">
    <div class="section-heading"><div><span class="eyebrow">CAMINHO ATÉ A FINAL</span><h2>Chaveamento dos campeonatos</h2></div></div>
    @if($selectedRoom)
        <p class="explanation">Chaves completas dos campeonatos da sua sala, com a turma em destaque.</p>
    @endif
    @forelse($tournaments as $tournament)
        <article class="public-tournament">
            <h3>{{ $tournament->modality?->name ?? 'Campeonato' }}</h3>
            <p class="game-category">{{ $tournament->modality?->category }} · {{ $tournament->modality?->education_level }} · {{ $tournament->status === 'completed' ? 'Encerrado' : 'Em andamento' }}</p>
            <p class="explanation">Deslize para o lado para acompanhar todas as fases.</p>
            <div class="public-bracket-scroll" id="tournament-{{ $tournament->id }}" data-dashsports-preserve tabindex="0" role="region" aria-label="Chaveamento de {{ $tournament->modality?->name }}">
                <div class="public-bracket">
                    <svg class="public-bracket-lines" aria-hidden="true"></svg>
                    @foreach($tournament->games->groupBy('tournament_round') as $roundGames)
                        <section class="public-bracket-round">
                            <h4>{{ $roundGames->first()->round_name }}</h4>
                            <div class="public-bracket-matches">
                            @foreach($roundGames as $game)
                                @php
                                    $finished = in_array($game->status, ['played', 'finalized']);
                                    $showScore = ! $game->is_bye && ($finished || $game->status === 'in_progress');
                                    $status = $game->is_bye ? 'Avança automaticamente' : match ($game->status) {
                                        'played', 'finalized' => 'Finalizada',
                                        'in_progress' => 'Em andamento',
                                        'scheduled' => 'Agendada',
                                        'canceled' => 'Cancelada',
                                        default => 'A definir',
                                    };
                                @endphp
                                <article class="public-bracket-match" data-game-id="{{ $game->id }}" data-next-game="{{ $game->next_game_id }}" data-next-slot="{{ $game->next_slot }}" data-loser-next-game="{{ $game->loser_next_game_id }}" data-loser-next-slot="{{ $game->loser_next_slot }}">
                                    <div class="public-match-heading"><strong>{{ $game->is_third_place ? 'Disputa de 3º lugar' : 'Partida '.$game->match_number }}</strong><span>{{ $status }}</span></div>
                                    @foreach(['home', 'away'] as $side)
                                        @php($team = $side === 'home' ? $game->homeRoom : $game->awayRoom)
                                        <div @class(['public-bracket-team', 'selected' => $team && $selectedRoom?->id === $team->id, 'winner' => $team && $game->winner_room_id === $team->id])>
                                            <span>{{ $team?->name ?? ($game->is_bye ? 'Sem adversário' : 'A definir') }}</span><strong>{{ $showScore ? ($game->{$side.'_score'} ?? '—') : '—' }}</strong>
                                        </div>
                                    @endforeach
                                    @if($game->winnerRoom)
                                        <p class="public-match-winner">{{ $game->is_bye ? 'Classificado' : 'Vencedor' }}: {{ $game->winnerRoom->name }}</p>
                                    @endif
                                    @unless($game->is_bye)
                                        <div class="game-footer"><time>{{ $game->scheduled_at?->format('d/m/Y · H:i') ?? ($game->scheduled_date ? $game->scheduled_date->format('d/m/Y').' · '.($game->scheduled_time ? substr($game->scheduled_time, 0, 5) : 'Horário a definir') : 'Data a definir') }}</time>@if($game->location)<span>{{ $game->location }}</span>@endif</div>
                                    @endunless
                                </article>
                            @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </div>
        </article>
    @empty
        <p class="empty">Nenhum campeonato para os filtros selecionados.</p>
    @endforelse
</section>
