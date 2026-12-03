@extends('dashsports.teacher.layout')

@section('title', 'Campeonatos')
@section('page-title', 'Campeonatos eliminatórios')

@section('content')
<style>
    .bracket-scroll { overflow-x: auto; padding: 1rem .25rem; }
    .bracket { position: relative; display: flex; align-items: stretch; gap: 1.5rem; min-width: max-content; }
    .bracket-round { display: flex; flex: 0 0 250px; flex-direction: column; justify-content: space-around; }
    .bracket-lines { position: absolute; inset: 0; z-index: 0; overflow: visible; pointer-events: none; }
    .bracket-lines path { fill: none; stroke: var(--text); stroke-width: 1.25; opacity: .35; }
    .bracket-match { position: relative; z-index: 1; }
    .bracket-match-button { width: 100%; padding: .8rem; color: var(--text); text-align: left; background: var(--panel); border: 1px solid var(--line); border-radius: .75rem; box-shadow: var(--shadow-sm); }
    .bracket-match-button:hover { border-color: var(--red); }
    .bracket-team { display: flex; justify-content: space-between; gap: .75rem; padding: .3rem 0; }
    .bracket-team + .bracket-team { border-top: 1px solid var(--line); }
    #gameResultModal .modal-content > form { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; overflow: hidden; }
    #gameResultModal .modal-body { flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
</style>
@php
    $availableModalities = $modalities->filter(fn ($modality) =>
        $modality->rooms->count() >= 2 && ! $modality->tournaments->contains('status', 'active')
    )->values();
    $modalityOptions = $availableModalities->mapWithKeys(fn ($modality) => [
        $modality->id => [
            'name' => $modality->name,
            'rooms' => $modality->rooms->sortBy('name')->map(fn ($room) => [
                'id' => $room->id,
                'name' => $room->name,
            ])->values(),
        ],
    ]);
@endphp

<div class="card card-soft mb-4">
    <div class="card-body">
        <div class="mb-3">
            <h5 class="mb-1">Novo campeonato</h5>
            <p class="text-muted mb-0">Monte os confrontos da primeira rodada conforme o sorteio feito fora do site. Os times sem adversário avançam automaticamente.</p>
        </div>

        @if($availableModalities->isEmpty())
            <div class="alert alert-info mb-0">Nenhuma modalidade está disponível para iniciar um campeonato. É necessário ter pelo menos dois times inscritos e nenhum campeonato em andamento.</div>
        @else
            <form method="POST" action="{{ route('dashsports.teacher.tournaments.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-lg-5">
                        <label for="tournamentModality" class="form-label">Modalidade</label>
                        <select name="modality_id" id="tournamentModality" class="form-select" required>
                            <option value="">Selecione</option>
                            @foreach($availableModalities as $modality)
                                <option value="{{ $modality->id }}" {{ (string) old('modality_id') === (string) $modality->id ? 'selected' : '' }}>
                                    {{ $modality->name }} · {{ $modality->rooms->count() }} times
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="bracketSummary" class="small text-muted mt-3" aria-live="polite"></div>
                <div id="bracketPairings" class="row g-3 mt-1"></div>
                <button class="btn app-btn-primary mt-3" id="createTournamentButton" disabled>Criar chave</button>
            </form>
        @endif
    </div>
</div>

@forelse($tournaments as $tournament)
    <div class="card card-soft mb-4">
        <div class="card-body">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
                <div>
                    <h5 class="mb-1">{{ $tournament->modality?->name ?? 'Campeonato' }}</h5>
                    <span class="text-muted">{{ $tournament->modality?->category }} · {{ $tournament->modality?->education_level }}</span>
                    <div class="small text-muted mt-1">Pontuação por colocação: 1º 10 pts · 2º 8 pts · 3º 6 pts · 4º 4 pts · demais 2 pts. Cartões reduzem a pontuação da sala.</div>
                </div>
                <span class="badge bg-{{ $tournament->status === 'completed' ? 'success' : 'primary' }} align-self-start">
                    {{ $tournament->status === 'completed' ? 'Concluído' : 'Em andamento' }}
                </span>
                <form method="POST" action="{{ route('dashsports.teacher.tournaments.destroy', $tournament) }}" data-delete-title="Excluir campeonato?" data-delete-text="Todas as partidas, resultados e pontuações vinculadas serão removidos. Esta ação não pode ser desfeita." data-delete-confirm="Sim, excluir campeonato">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Excluir campeonato</button>
                </form>
            </div>

            @php
                $rounds = $tournament->games->groupBy('tournament_round');
            @endphp
            <div class="bracket-scroll">
                <div class="bracket" style="min-height: {{ max(520, ($rounds->first()?->count() ?? 1) * 145) }}px">
                    <svg class="bracket-lines" aria-hidden="true"></svg>
                    @foreach($rounds as $roundGames)
                        <section class="bracket-round">
                            <h6 class="border-bottom pb-2 mb-3">{{ $roundGames->first()->round_name }}</h6>
                            @foreach($roundGames as $game)
                                @php
                                    $matchData = [
                                        'id' => $game->id,
                                        'url' => route('dashsports.teacher.games.update', $game),
                                        'round' => $game->round_name,
                                        'match' => $game->match_number,
                                        'home' => [
                                            'id' => $game->home_room_id,
                                            'name' => $game->homeRoom?->name ?? 'A definir',
                                            'students' => $game->homeRoom?->students
                                                ->where('is_active', true)
                                                ->filter(fn ($student) => $student->modalities->contains('id', $game->modality_id))
                                                ->map(fn ($student) => ['id' => $student->id, 'name' => $student->name])
                                                ->values() ?? [],
                                        ],
                                        'away' => [
                                            'id' => $game->away_room_id,
                                            'name' => $game->awayRoom?->name ?? 'A definir',
                                            'students' => $game->awayRoom?->students
                                                ->where('is_active', true)
                                                ->filter(fn ($student) => $student->modalities->contains('id', $game->modality_id))
                                                ->map(fn ($student) => ['id' => $student->id, 'name' => $student->name])
                                                ->values() ?? [],
                                        ],
                                        'home_score' => $game->home_score,
                                        'away_score' => $game->away_score,
                                        'winner_room_id' => $game->winner_room_id,
                                        'scheduled_date' => $game->scheduled_date?->format('Y-m-d'),
                                        'scheduled_time' => $game->scheduled_time ? substr($game->scheduled_time, 0, 5) : null,
                                        'location' => $game->location,
                                        'bye' => $game->is_bye,
                                        'scoring_unit' => $tournament->modality?->scoring_unit ?? 'points',
                                        'scores' => $game->scoreEvents->map(fn ($event) => [
                                            'room_id' => $event->room_id,
                                            'student_id' => $event->student_id,
                                            'goals' => $event->goals,
                                            'points' => $event->points,
                                            'minute' => $event->minute,
                                        ])->values(),
                                        'cards' => $game->cards->map(fn ($card) => [
                                            'room_id' => $card->room_id,
                                            'student_id' => $card->student_id,
                                            'card_type' => $card->card_type,
                                            'minute' => $card->minute,
                                            'description' => $card->description,
                                        ])->values(),
                                    ];
                                @endphp
                                <div class="bracket-match" data-game-id="{{ $game->id }}" data-next-game="{{ $game->next_game_id }}" data-next-slot="{{ $game->next_slot }}" data-loser-next-game="{{ $game->loser_next_game_id }}" data-loser-next-slot="{{ $game->loser_next_slot }}">
                                    @if($game->is_bye)
                                        <div class="dashboard-item">
                                            <div class="small text-muted mb-1">Avanço automático</div>
                                            <div class="fw-semibold">{{ $game->homeRoom?->name }} avançou</div>
                                        </div>
                                        <form method="POST" action="{{ route('dashsports.teacher.tournaments.games.destroy', $game) }}" class="mt-2" data-delete-title="Excluir partida?" data-delete-text="O time avançado será removido do confronto seguinte. A exclusão será bloqueada se uma rodada posterior já tiver sido disputada." data-delete-confirm="Sim, excluir partida">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger w-100">Excluir partida</button>
                                        </form>
                                    @elseif($game->home_room_id && $game->away_room_id)
                                        <button type="button" class="bracket-match-button" data-match="{{ json_encode($matchData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-bs-toggle="modal" data-bs-target="#gameResultModal">
                                            <span class="d-flex justify-content-between small text-muted mb-2">
                                                <span>{{ $game->is_third_place ? 'Disputa de 3º lugar' : 'Partida '.$game->match_number }}</span>
                                                <span>{{ $game->status === 'finalized' ? 'Finalizada' : ($game->status === 'in_progress' ? 'Em andamento' : ($game->scheduled_date || $game->scheduled_time ? 'Agendada' : 'Agendar partida')) }}</span>
                                            </span>
                                            <span class="bracket-team">
                                                <span>{{ $game->homeRoom?->name }}</span>
                                                <strong>{{ $game->home_score ?? '—' }}</strong>
                                            </span>
                                            <span class="bracket-team">
                                                <span>{{ $game->awayRoom?->name }}</span>
                                                <strong>{{ $game->away_score ?? '—' }}</strong>
                                            </span>
                                            @if($game->winnerRoom)
                                                <span class="small text-success d-block mt-2">Vencedor: {{ $game->winnerRoom->name }}</span>
                                            @endif
                                            @if($game->scheduled_date || $game->scheduled_time)
                                                <span class="small text-muted d-block mt-2">
                                                    {{ $game->scheduled_date?->format('d/m/Y') ?? 'Data não definida' }}
                                                    @if($game->scheduled_time) · {{ substr((string) $game->scheduled_time, 0, 5) }} @endif
                                                </span>
                                            @endif
                                        </button>
                                        <form method="POST" action="{{ route('dashsports.teacher.tournaments.games.destroy', $game) }}" class="mt-2" data-delete-title="Excluir partida?" data-delete-text="O time avançado será removido do confronto seguinte. A exclusão será bloqueada se uma rodada posterior já tiver sido disputada." data-delete-confirm="Sim, excluir partida">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger w-100">Excluir partida</button>
                                        </form>
                                    @else
                                        <div class="dashboard-item">
                                            <div class="small text-muted mb-1">Aguardando times</div>
                                            <div>{{ $game->homeRoom?->name ?? 'A definir' }}</div>
                                            <div>{{ $game->awayRoom?->name ?? 'A definir' }}</div>
                                        </div>
                                        <form method="POST" action="{{ route('dashsports.teacher.tournaments.games.destroy', $game) }}" class="mt-2" data-delete-title="Excluir partida?" data-delete-text="A exclusão será bloqueada se uma rodada posterior já tiver sido disputada." data-delete-confirm="Sim, excluir partida">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger w-100">Excluir partida</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </div>

            @php
                $scoringUnit = $tournament->modality?->scoring_unit === 'goals' ? 'goals' : 'points';
                $scorers = $tournament->games
                    ->flatMap(fn ($game) => $game->scoreEvents)
                    ->groupBy('student_id')
                    ->map(function ($events) use ($scoringUnit) {
                        $firstEvent = $events->first();

                        return [
                            'student' => $firstEvent->student,
                            'room' => $firstEvent->room,
                            'total' => $events->sum($scoringUnit),
                        ];
                    })
                    ->filter(fn ($scorer) => $scorer['total'] > 0)
                    ->sortByDesc('total')
                    ->take(10);
            @endphp
            <div class="mt-4">
                <h6 class="mb-2">{{ $scoringUnit === 'goals' ? 'Artilheiros' : 'Maiores pontuadores' }} · {{ $tournament->modality?->name }}</h6>
                @if($scorers->isEmpty())
                    <p class="small text-muted mb-0">Ainda não há pontuações individuais registradas neste campeonato.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>#</th><th>Estudante</th><th>Sala</th><th>{{ $scoringUnit === 'goals' ? 'Gols' : 'Pontos' }}</th></tr></thead>
                            <tbody>
                                @foreach($scorers as $scorer)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $scorer['student']?->name ?? 'Estudante' }}</td>
                                        <td>{{ $scorer['room']?->name ?? '—' }}</td>
                                        <td>{{ $scorer['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if($tournament->status === 'completed')
                <div class="alert alert-success">
                    Campeão: <strong>{{ $tournament->games->where('is_third_place', false)->last()?->winnerRoom?->name ?? 'A definir' }}</strong>
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Colocação</th><th>Time</th><th>Pontos</th></tr></thead>
                        <tbody>
                            @foreach($tournament->placements->sortBy(fn ($placement) => $placement->placement ?? 5) as $placement)
                                <tr>
                                    <td>{{ $placement->placement ? $placement->placement.'º lugar' : '5º lugar ou abaixo' }}</td>
                                    <td>{{ $placement->room?->name }}</td>
                                    <td>{{ $placement->points }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="alert alert-light border">Nenhum campeonato criado ainda.</div>
@endforelse

<div class="modal fade" id="gameResultModal" tabindex="-1" aria-labelledby="gameResultModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" id="gameResultForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" id="gameFormStatus" value="in_progress">
                <input type="hidden" name="scores_present" value="1">
                <input type="hidden" name="cards_present" value="1">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="gameResultModalTitle">Resultado da partida</h5>
                        <div class="small text-muted" id="gameResultSubtitle"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label" id="homeScoreLabel">Time 1</label>
                            <input type="number" min="0" name="home_score" id="modalHomeScore" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label" id="awayScoreLabel">Time 2</label>
                            <input type="number" min="0" name="away_score" id="modalAwayScore" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Vencedor do desempate (somente se houver empate)</label>
                            <select name="winner_room_id" id="modalWinner" class="form-select">
                                <option value="">Definido pelo placar</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Data</label>
                            <input type="date" name="scheduled_date" id="modalScheduledDate" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Horário</label>
                            <input type="time" name="scheduled_time" id="modalScheduledTime" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Local</label>
                            <input type="text" name="location" id="modalLocation" class="form-control">
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h6 class="mb-0">Pontuações individuais</h6>
                            <small class="text-muted" id="scoreScoringHint">A pontuação individual atualiza o placar conforme a modalidade.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addGameScore">Adicionar</button>
                    </div>
                    <div id="gameScores" class="d-flex flex-column gap-2"></div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h6 class="mb-0">Cartões</h6>
                            <small class="text-muted">Amarelo: −3 pontos da sala · Vermelho: −5 pontos da sala.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-warning" id="addGameCard">Adicionar</button>
                    </div>
                    <div id="gameCards" class="d-flex flex-column gap-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-outline-secondary" data-game-status="scheduled">Agendar partida</button>
                    <button type="submit" class="btn btn-outline-primary" data-game-status="in_progress">Salvar andamento</button>
                    <button type="submit" class="btn app-btn-primary" data-game-status="finalized">Finalizar partida</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($legacyGames->isNotEmpty())
    <div class="card card-soft">
        <div class="card-body">
            <h5 class="mb-3">Partidas anteriores à chave</h5>
            <p class="small text-muted">Partidas já cadastradas foram mantidas no histórico. Novos jogos devem ser criados dentro de um campeonato.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Modalidade</th>
                            <th>Times</th>
                            <th>Data/Hora</th>
                            <th>Placar</th>
                            <th>Atualizar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($legacyGames as $game)
                            <tr>
                                <td>{{ $game->modality?->name ?? '—' }}</td>
                                <td>{{ $game->homeRoom?->name ?? '—' }} x {{ $game->awayRoom?->name ?? '—' }}</td>
                                <td>{{ $game->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>{{ $game->home_score ?? '—' }} x {{ $game->away_score ?? '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('dashsports.teacher.games.update', $game) }}" class="d-flex gap-2 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="finalized">
                                        <input type="number" min="0" name="home_score" value="{{ $game->home_score }}" class="form-control form-control-sm" style="width: 70px" aria-label="Placar {{ $game->homeRoom?->name }}">
                                        <input type="number" min="0" name="away_score" value="{{ $game->away_score }}" class="form-control form-control-sm" style="width: 70px" aria-label="Placar {{ $game->awayRoom?->name }}">
                                        <button class="btn btn-sm btn-outline-success">Salvar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

<script>
    const modalityOptions = @json($modalityOptions);
    const initialMatches = @json(old('matches', []));
    const modalitySelect = document.getElementById('tournamentModality');
    const pairings = document.getElementById('bracketPairings');
    const summary = document.getElementById('bracketSummary');
    const createButton = document.getElementById('createTournamentButton');

    if (modalitySelect) {
        const syncPairings = () => {
            const modality = modalityOptions[modalitySelect.value];
            pairings.innerHTML = '';
            createButton.disabled = !modality;
            if (!modality) {
                summary.textContent = '';
                return;
            }

            const teamCount = modality.rooms.length;
            let bracketSize = 1;
            while (bracketSize < teamCount) bracketSize *= 2;
            const matchCount = teamCount - bracketSize / 2;
            const byeCount = teamCount - matchCount * 2;
            summary.textContent = `${teamCount} times · ${matchCount} confronto(s) para definir · ${byeCount} avanço(s) automático(s). Os outros times avançam conforme os resultados.`;

            for (let index = 0; index < matchCount; index++) {
                const card = document.createElement('div');
                card.className = 'col-lg-6';
                card.innerHTML = `
                    <div class="dashboard-item">
                        <div class="fw-semibold mb-2">Confronto ${index + 1}</div>
                        <div class="row g-2">
                            <div class="col-6"><select name="matches[${index}][home_room_id]" class="form-select team-choice" required><option value="">Time 1</option></select></div>
                            <div class="col-6"><select name="matches[${index}][away_room_id]" class="form-select team-choice" required><option value="">Time 2</option></select></div>
                        </div>
                    </div>`;
                const selects = card.querySelectorAll('select');
                selects.forEach((select, selectIndex) => {
                    modality.rooms.forEach(room => {
                        const option = document.createElement('option');
                        option.value = room.id;
                        option.textContent = room.name;
                        const oldMatch = initialMatches[index];
                        const key = selectIndex === 0 ? 'home_room_id' : 'away_room_id';
                        if (oldMatch && String(oldMatch[key]) === String(room.id)) option.selected = true;
                        select.appendChild(option);
                    });
                    select.addEventListener('change', updateChoices);
                });
                pairings.appendChild(card);
            }
            updateChoices();
        };

        const updateChoices = () => {
            const selects = [...pairings.querySelectorAll('.team-choice')];
            const selectedIds = selects.map(select => select.value).filter(Boolean);
            selects.forEach(select => {
                [...select.options].forEach(option => {
                    option.disabled = option.value !== '' && option.value !== select.value && selectedIds.includes(option.value);
                });
            });
            createButton.disabled = selects.some(select => !select.value);
        };

        modalitySelect.addEventListener('change', syncPairings);
        if (modalitySelect.value) syncPairings();
    }

    const drawBracketConnections = bracket => {
        const svg = bracket.querySelector('.bracket-lines');
        const bounds = bracket.getBoundingClientRect();
        const width = bracket.scrollWidth;
        const height = bracket.offsetHeight;
        svg.setAttribute('width', width);
        svg.setAttribute('height', height);
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
        svg.replaceChildren();

        const matches = [...bracket.querySelectorAll('.bracket-match[data-game-id]')];
        const byId = new Map(matches.map(match => [match.dataset.gameId, match]));
        matches.forEach(match => {
            const source = match.getBoundingClientRect();
            const links = [
                [match.dataset.nextGame, match.dataset.nextSlot],
                [match.dataset.loserNextGame, match.dataset.loserNextSlot],
            ];

            links.forEach(([targetId, slot]) => {
                const targetMatch = byId.get(targetId);
                if (!targetMatch) return;
                const target = targetMatch.getBoundingClientRect();
                const startX = source.right - bounds.left;
                const startY = source.top + source.height / 2 - bounds.top;
                const endX = target.left - bounds.left;
                const endY = target.top + target.height * (slot === 'home' ? .35 : .7) - bounds.top;
                const middleX = (startX + endX) / 2;
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', `M ${startX} ${startY} H ${middleX} V ${endY} H ${endX}`);
                svg.appendChild(path);
            });
        });
    };

    document.querySelectorAll('.bracket').forEach(bracket => {
        requestAnimationFrame(() => drawBracketConnections(bracket));
    });
    window.addEventListener('resize', () => {
        document.querySelectorAll('.bracket').forEach(drawBracketConnections);
    });

    const resultModal = document.getElementById('gameResultModal');
    if (resultModal) {
        const scoreRows = document.getElementById('gameScores');
        const cardRows = document.getElementById('gameCards');
        const resultForm = document.getElementById('gameResultForm');
        let currentMatch = null;
        let scoreRowIndex = 0;
        let cardRowIndex = 0;

        const makeElement = (tag, className, text) => {
            const element = document.createElement(tag);
            if (className) element.className = className;
            if (text !== undefined) element.textContent = text;
            return element;
        };

        const makeSelect = (name, label, options, value = '') => {
            const wrapper = makeElement('div', 'col-md-3');
            wrapper.appendChild(makeElement('label', 'form-label small', label));
            const select = makeElement('select', 'form-select form-select-sm');
            select.name = name;
            select.appendChild(new Option('Selecione', ''));
            options.forEach(option => {
                select.appendChild(new Option(option.label, option.value, false, String(option.value) === String(value)));
            });
            wrapper.appendChild(select);
            return {wrapper, select};
        };

        const teamOptions = () => [
            {label: currentMatch.home.name, value: currentMatch.home.id},
            {label: currentMatch.away.name, value: currentMatch.away.id},
        ].filter(option => option.value);

        const playerOptions = roomId => {
            const team = [currentMatch.home, currentMatch.away].find(item => String(item.id) === String(roomId));
            return team ? team.students.map(student => ({label: student.name, value: student.id})) : [];
        };

        const fillPlayerSelect = (select, roomId, selectedStudentId = '') => {
            select.replaceChildren(new Option('Selecione o aluno', ''));
            playerOptions(roomId).forEach(player => {
                select.appendChild(new Option(player.label, player.value, false, String(player.value) === String(selectedStudentId)));
            });
            select.disabled = !roomId || select.options.length <= 1;
        };

        const recalculateMatchScore = () => {
            if (!currentMatch) return;

            const scoreField = currentMatch.scoring_unit === 'goals' ? 'goals' : 'points';
            const totals = new Map([
                [String(currentMatch.home.id), 0],
                [String(currentMatch.away.id), 0],
            ]);

            scoreRows.querySelectorAll('[data-score-row]').forEach(row => {
                const roomId = row.querySelector('select[name$="[room_id]"]').value;
                const value = Number(row.querySelector(`[data-score-metric="${scoreField}"]`).value) || 0;
                if (totals.has(roomId)) totals.set(roomId, totals.get(roomId) + value);
            });

            document.getElementById('modalHomeScore').value = totals.get(String(currentMatch.home.id));
            document.getElementById('modalAwayScore').value = totals.get(String(currentMatch.away.id));
        };

        const addScoreRow = (score = {}) => {
            const index = scoreRowIndex++;
            const row = makeElement('div', 'row g-2 align-items-end border rounded p-2');
            row.dataset.scoreRow = '1';
            const roomField = makeSelect(`scores[${index}][room_id]`, 'Time', teamOptions(), score.room_id);
            const studentField = makeSelect(`scores[${index}][student_id]`, 'Aluno', [], score.student_id);
            studentField.select.required = false;
            studentField.select.disabled = true;
            roomField.select.addEventListener('change', () => {
                fillPlayerSelect(studentField.select, roomField.select.value);
                recalculateMatchScore();
            });
            fillPlayerSelect(studentField.select, score.room_id, score.student_id);
            row.append(roomField.wrapper, studentField.wrapper);

            [['goals', 'Gols', 0], ['points', 'Pontos', 0]].forEach(([key, label, minimum]) => {
                const wrapper = makeElement('div', 'col-4 col-md-2');
                const isScoringMetric = key === currentMatch.scoring_unit;
                wrapper.appendChild(makeElement('label', 'form-label small', isScoringMetric ? `${label} (placar)` : `${label} (individual)`));
                const input = makeElement('input', 'form-control form-control-sm');
                input.type = 'number';
                input.min = String(minimum);
                input.name = `scores[${index}][${key}]`;
                input.value = score[key] ?? 0;
                input.dataset.scoreMetric = key;
                if (isScoringMetric) input.addEventListener('input', recalculateMatchScore);
                wrapper.appendChild(input);
                row.appendChild(wrapper);
            });

            const minuteWrapper = makeElement('div', 'col-5 col-md-2');
            minuteWrapper.appendChild(makeElement('label', 'form-label small', 'Minuto'));
            const minute = makeElement('input', 'form-control form-control-sm');
            minute.name = `scores[${index}][minute]`;
            minute.placeholder = "05'";
            minute.value = score.minute ?? '';
            minuteWrapper.appendChild(minute);
            row.appendChild(minuteWrapper);

            const removeWrapper = makeElement('div', 'col-3 col-md-1');
            const removeButton = makeElement('button', 'btn btn-sm btn-outline-danger w-100', '×');
            removeButton.type = 'button';
            removeButton.dataset.removeRow = '1';
            removeWrapper.appendChild(removeButton);
            row.appendChild(removeWrapper);
            scoreRows.appendChild(row);
        };

        const addCardRow = (card = {}) => {
            const index = cardRowIndex++;
            const row = makeElement('div', 'row g-2 align-items-end border rounded p-2');
            const roomField = makeSelect(`cards[${index}][room_id]`, 'Time', teamOptions(), card.room_id);
            const studentField = makeSelect(`cards[${index}][student_id]`, 'Aluno', [], card.student_id);
            studentField.select.required = false;
            studentField.select.disabled = true;
            roomField.select.addEventListener('change', () => fillPlayerSelect(studentField.select, roomField.select.value));
            fillPlayerSelect(studentField.select, card.room_id, card.student_id);
            row.append(roomField.wrapper, studentField.wrapper);

            const typeField = makeSelect(`cards[${index}][card_type]`, 'Cartão', [
                {label: 'Amarelo (−3)', value: 'yellow'},
                {label: 'Vermelho (−5)', value: 'red'},
            ], card.card_type);
            typeField.select.required = false;
            row.appendChild(typeField.wrapper);

            const minuteWrapper = makeElement('div', 'col-5 col-md-2');
            minuteWrapper.appendChild(makeElement('label', 'form-label small', 'Minuto'));
            const minute = makeElement('input', 'form-control form-control-sm');
            minute.name = `cards[${index}][minute]`;
            minute.placeholder = "05'";
            minute.value = card.minute ?? '';
            minuteWrapper.appendChild(minute);
            row.appendChild(minuteWrapper);

            const removeWrapper = makeElement('div', 'col-3 col-md-1');
            const removeButton = makeElement('button', 'btn btn-sm btn-outline-danger w-100', '×');
            removeButton.type = 'button';
            removeButton.dataset.removeRow = '1';
            removeWrapper.appendChild(removeButton);
            row.appendChild(removeWrapper);
            cardRows.appendChild(row);
        };

        resultModal.addEventListener('show.bs.modal', event => {
            const trigger = event.relatedTarget;
            currentMatch = JSON.parse(trigger.dataset.match);
            document.getElementById('gameFormStatus').value = 'in_progress';
            resultForm.action = currentMatch.url;
            document.getElementById('gameResultModalTitle').textContent = currentMatch.round;
            document.getElementById('gameResultSubtitle').textContent = `Partida ${currentMatch.match}: ${currentMatch.home.name} x ${currentMatch.away.name}`;
            document.getElementById('homeScoreLabel').textContent = currentMatch.home.name;
            document.getElementById('awayScoreLabel').textContent = currentMatch.away.name;
            document.getElementById('modalHomeScore').value = currentMatch.home_score ?? '';
            document.getElementById('modalAwayScore').value = currentMatch.away_score ?? '';
            document.getElementById('scoreScoringHint').textContent = currentMatch.scoring_unit === 'goals'
                ? 'Os gols registrados pelos estudantes são somados automaticamente ao placar.'
                : 'Os pontos registrados pelos estudantes são somados automaticamente ao placar.';
            document.getElementById('modalWinner').replaceChildren(new Option('Definido pelo placar', ''));
            [currentMatch.home, currentMatch.away].forEach(team => {
                document.getElementById('modalWinner').appendChild(new Option(team.name, team.id, false, String(team.id) === String(currentMatch.winner_room_id)));
            });
            document.getElementById('modalScheduledDate').value = currentMatch.scheduled_date ?? '';
            document.getElementById('modalScheduledTime').value = currentMatch.scheduled_time ?? '';
            document.getElementById('modalLocation').value = currentMatch.location ?? '';
            scoreRows.replaceChildren();
            cardRows.replaceChildren();
            scoreRowIndex = 0;
            cardRowIndex = 0;
            currentMatch.scores.forEach(addScoreRow);
            currentMatch.cards.forEach(addCardRow);
            if (currentMatch.scores.length) recalculateMatchScore();
        });

        document.getElementById('addGameScore').addEventListener('click', () => addScoreRow());
        document.getElementById('addGameCard').addEventListener('click', () => addCardRow());
        [scoreRows, cardRows].forEach(container => container.addEventListener('click', event => {
            if (event.target.matches('[data-remove-row]')) {
                const row = event.target.closest('.row');
                const wasScoreRow = row.hasAttribute('data-score-row');
                row.remove();
                if (wasScoreRow) recalculateMatchScore();
            }
        }));

        resultForm.addEventListener('submit', event => {
            const submissionStatus = event.submitter ? event.submitter.dataset.gameStatus : 'in_progress';
            const finalizing = submissionStatus === 'finalized';
            document.getElementById('gameFormStatus').value = submissionStatus;

            if (submissionStatus === 'scheduled') {
                const date = document.getElementById('modalScheduledDate');
                const time = document.getElementById('modalScheduledTime');
                if (!date.value || !time.value) {
                    event.preventDefault();
                    (date.value ? time : date).focus();
                    alert('Informe o dia e o horário para agendar a partida.');
                    return;
                }
            }

            for (const row of scoreRows.querySelectorAll('[data-score-row]')) {
                const selects = [...row.querySelectorAll('select')];
                const roomId = selects[0].value;
                const studentId = selects[1].value;
                const hasScore = [...row.querySelectorAll('input[type="number"]')].some(input => Number(input.value) > 0);
                const hasMinute = row.querySelector('input[name$="[minute]"]').value.trim() !== '';

                if ((hasScore || hasMinute) && (!roomId || !studentId)) {
                    event.preventDefault();
                    alert('Selecione o time e o estudante para cada pontuação registrada.');
                    return;
                }

                if (!roomId || !studentId) {
                    row.querySelectorAll('[name]').forEach(input => { input.disabled = true; });
                }
            }

            for (const row of cardRows.children) {
                const selects = [...row.querySelectorAll('select')];
                const hasAnyValue = selects.some(select => select.value) || row.querySelector('input[name$="[minute]"]').value.trim() !== '';
                const isComplete = selects.every(select => select.value);

                if (hasAnyValue && !isComplete) {
                    event.preventDefault();
                    alert('Preencha time, estudante e tipo de cartão para cada cartão registrado.');
                    return;
                }

                if (!hasAnyValue) {
                    row.querySelectorAll('[name]').forEach(input => { input.disabled = true; });
                }
            }

            const home = Number(document.getElementById('modalHomeScore').value);
            const away = Number(document.getElementById('modalAwayScore').value);
            if (finalizing && (!document.getElementById('modalHomeScore').value || !document.getElementById('modalAwayScore').value)) {
                event.preventDefault();
                document.getElementById('modalHomeScore').focus();
                alert('Informe o placar para finalizar a partida.');
                return;
            }

            if (finalizing && home === away && !document.getElementById('modalWinner').value) {
                event.preventDefault();
                document.getElementById('modalWinner').focus();
                alert('Selecione o vencedor do desempate para finalizar uma partida empatada.');
            }
        });
    }
</script>
@endsection
