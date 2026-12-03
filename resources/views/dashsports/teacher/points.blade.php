@extends('dashsports.teacher.layout')
@section('title', 'Pontos e classificação | Professor')
@section('page-title', 'Pontos e classificação')
@section('content')
<style>
    .points-page { max-width: 1100px; margin: auto; }
    .points-page .points-intro { color: var(--text-dim); }
    .points-toolbar { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; margin: 24px 0; }
    .points-toolbar > div { flex: 1; min-width: 200px; }
    .points-level { margin: 32px 0; }
    .points-level-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; }
    .points-level-heading h5 { margin: 0; }
    .points-pending { border-left: 3px solid #d39113; background: #fff8e7; padding: 12px 16px; border-radius: 8px; color: #775009; margin-bottom: 16px; font-size: .875rem; }
    .points-room { border: 1px solid var(--line); background: var(--panel); border-radius: 14px; margin: 10px 0; overflow: hidden; }
    .points-room.is-leading { border-color: #adceb9; }
    .points-room summary { list-style: none; cursor: pointer; padding: 18px 20px; }
    .points-room summary::-webkit-details-marker { display: none; }
    .points-room summary:hover { background: var(--panel-soft); }
    .points-room summary:focus-visible { outline: 3px solid var(--red); outline-offset: -3px; }
    .points-overview { display: grid; grid-template-columns: minmax(180px, 1fr) minmax(280px, 420px); gap: 20px; align-items: center; }
    .points-identity { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .points-position { display: grid; place-items: center; flex-shrink: 0; width: 44px; height: 44px; border-radius: 12px; background: var(--panel-soft); font-size: 1.2rem; font-weight: 700; }
    .is-leading .points-position { background: #e8f5ed; color: #24633f; }
    .points-name { font-size: 1.1rem; font-weight: 700; overflow-wrap: anywhere; }
    .points-caption { font-size: .75rem; color: var(--text-dim); }
    .points-math { display: grid; grid-template-columns: 1fr auto 1fr auto 1fr; align-items: center; gap: 8px; text-align: center; }
    .points-number { display: block; font-size: 1.45rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .points-earned { color: #24633f; }
    .points-discount { color: #b32632; }
    .points-total { padding: 8px; border-radius: 10px; background: var(--panel-soft); }
    .points-total .points-number { font-size: 1.65rem; }
    .points-reason { display: flex; justify-content: space-between; gap: 16px; margin-top: 12px; font-size: .8rem; color: var(--text-dim); }
    .points-expand { color: var(--red); white-space: nowrap; font-weight: 600; }
    .points-expand::after { content: ' +'; }
    details[open] > summary .points-expand::after { content: ' −'; }
    .points-details { border-top: 1px solid var(--line); padding: 20px; }
    .points-detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; }
    .points-entry { border-bottom: 1px solid var(--line); padding: 12px 0; font-size: .875rem; }
    .points-entry:last-child { border-bottom: 0; }
    .points-entry-top { display: flex; justify-content: space-between; gap: 12px; }
    .points-entry-top > strong:last-child { white-space: nowrap; }
    .points-rules { padding: 18px 20px; border: 1px solid var(--line); border-radius: 14px; background: var(--panel); }
    .points-rules summary { cursor: pointer; font-weight: 600; }
    .points-rules p { margin-top: 12px; margin-bottom: 0; font-size: .875rem; color: var(--text-dim); }
    @media(max-width: 700px) {
        .points-overview, .points-detail-grid { grid-template-columns: 1fr; gap: 16px; }
        .points-room summary, .points-details { padding: 16px; }
        .points-reason { flex-direction: column; gap: 8px; }
        .points-level-heading { align-items: start; flex-direction: column; gap: 4px; }
    }
</style>
<div class="points-page">
<a href="{{ route('dashsports.teacher.dashboard') }}" class="small text-muted">← Voltar ao dashboard</a>
<h2 class="mt-3 mb-2">Quem está na frente?</h2>
<p class="points-intro mb-0">Pontos ganhos nos campeonatos, menos os descontos por cartões. O maior total fica na frente.</p>
<form method="GET" action="{{ route('dashsports.teacher.points') }}" class="points-toolbar">
    <div><label for="pointsModality" class="form-label small">Ver classificação</label><select class="form-select" name="modality_id" id="pointsModality"><option value="">Geral · Todas as modalidades</option>@foreach($modalities as $modality)<option value="{{ $modality->id }}" @selected($modalityId === $modality->id)>{{ $modality->name }} · {{ $modality->category }} · {{ $modality->education_level }}</option>@endforeach</select></div>
    <button class="btn btn-danger">Filtrar</button>
</form>
<div id="teacherPoints" data-dashsports-live data-dashsports-live-preserve>
<p class="points-caption">{{ $modalityId ? 'Modalidade selecionada' : 'Geral · Todas as modalidades' }} · Atualização automática a cada 15 segundos</p>
@forelse($rankings as $level => $rows)
    @php($pendingCount = $rows->flatMap(fn ($row) => $row['pending'])->unique('id')->count())
    <section class="points-level" aria-label="Classificação de {{ $level }}">
        <div class="points-level-heading"><h5>{{ $level }}</h5><span class="points-caption">Clique em uma sala para ver os detalhes</span></div>
        @if($pendingCount)
            <div class="points-pending"><strong>Classificação provisória.</strong> {{ $pendingCount }} {{ $pendingCount === 1 ? 'campeonato ainda não pontuou' : 'campeonatos ainda não pontuaram' }}. Os cartões já estão sendo descontados.</div>
        @endif
        @foreach($rows as $row)
            <details @class(['points-room', 'is-leading' => $row['position'] === 1]) id="points-room-{{ $row['room']->id }}" data-dashsports-preserve>
                <summary>
                    <div class="points-overview">
                        <div class="points-identity">
                            <span class="points-position">{{ $row['position'] ? $row['position'].'º' : '—' }}</span>
                            <div><div class="points-name">{{ $row['room']->name }}</div><div class="points-caption">{{ $row['position'] === 1 ? 'Na liderança' : ($row['position'] ? 'Na classificação' : 'Sem posição definida') }}@if($row['pending']->isNotEmpty()) · Pontos a receber @endif</div></div>
                        </div>
                        <div class="points-math" aria-label="{{ $row['placement_points'] }} pts por colocação − {{ $row['card_penalty'] }} pts em cartões = {{ $row['points'] }} pts">
                            <div><span class="points-caption">Ganhos</span><strong class="points-number points-earned">{{ $row['placement_points'] }}</strong></div>
                            <span aria-hidden="true">−</span>
                            <div><span class="points-caption">Descontos</span><strong class="points-number {{ $row['card_penalty'] ? 'points-discount' : '' }}">{{ $row['card_penalty'] }}</strong></div>
                            <span aria-hidden="true">=</span>
                            <div class="points-total"><span class="points-caption">Total</span><strong class="points-number">{{ $row['points'] }}</strong></div>
                        </div>
                    </div>
                    <div class="points-reason"><span>{{ $row['explanation'] }}</span><span class="points-expand">Ver detalhes</span></div>
                </summary>
                <div class="points-details">
                    <div class="points-detail-grid">
                        <section>
                            <h6>Pontos ganhos</h6>
                            @forelse($row['placements'] as $placement)
                                <div class="points-entry">
                                    <div class="points-entry-top"><strong>{{ $placement->tournament?->modality?->name }}</strong><strong class="points-earned">+{{ $placement->points }} pts</strong></div>
                                    <div>{{ $placement->placement ? $placement->placement.'º lugar' : 'Participação' }} · {{ $placement->tournament?->modality?->category }}</div>
                                    <div class="points-caption">Campeonato #{{ $placement->tournament_id }}</div>
                                </div>
                            @empty
                                <p class="small text-muted">Ainda não recebeu pontos de campeonatos.</p>
                            @endforelse
                        </section>
                        <section>
                            <h6>Descontos por cartões · {{ $row['cards']->count() }}</h6>
                            @forelse($row['cards'] as $card)
                                <div class="points-entry">
                                    <div class="points-entry-top"><strong>{{ $card->student?->name ?? 'Aluno não disponível' }}</strong><strong class="points-discount">{{ $card->card_type === 'red' ? '−5 pts' : '−3 pts' }}</strong></div>
                                    <div>{{ $card->card_type === 'red' ? 'Cartão vermelho' : 'Cartão amarelo' }} · {{ $card->game->modality?->name }}</div>
                                    <div class="points-caption">{{ $card->game->homeRoom?->name ?? 'A definir' }} × {{ $card->game->awayRoom?->name ?? 'A definir' }} · {{ $card->game->round_name }}@if($card->minute !== null) · Minuto {{ $card->minute }}@endif</div>
                                    <div class="points-caption">{{ $card->game->modality?->category }} · Campeonato #{{ $card->game->tournament_id }} · Partida #{{ $card->game_id }}</div>
                                    <div class="mt-1">Motivo: {{ $card->description ?: 'Não informado no lançamento.' }}</div>
                                </div>
                            @empty
                                <p class="small text-muted">Nenhum cartão. Nenhum desconto.</p>
                            @endforelse
                        </section>
                    </div>
                    @if($row['pending']->isNotEmpty())
                        <div class="points-pending mt-3">
                            <strong>Pontuação de colocação pendente</strong>
                            @foreach($row['pending'] as $tournament)
                                <div class="mt-2">{{ $tournament->modality?->name }} · {{ $tournament->modality?->category }} · Campeonato #{{ $tournament->id }}:
                                @php($decisive = $tournament->games->filter(fn ($game) => $game->is_third_place || ! $game->next_game_id)->where('status', '!=', 'finalized'))
                                @forelse($decisive as $game)
                                    {{ $game->is_third_place ? 'Disputa de 3º lugar' : 'Final' }} ainda não finalizada{{ $loop->last ? '.' : ';' }}
                                @empty
                                    Encerramento ainda não registrado; confira as partidas.
                                @endforelse
                                </div>
                            @endforeach
                            <a class="d-inline-block mt-2 text-decoration-underline" href="{{ route('dashsports.teacher.games') }}">Conferir partidas →</a>
                        </div>
                    @endif
                    <p class="points-caption mt-3 mb-0">Critérios de desempate desta sala: saldo {{ $row['goal_difference'] }} · {{ $row['wins'] }} vitórias · {{ $row['goals_for'] }} pontos marcados nas partidas.</p>
                </div>
            </details>
        @endforeach
    </section>
@empty
    <p class="text-muted">Cadastre salas para acompanhar a classificação.</p>
@endforelse
</div>
<details class="points-rules">
    <summary>Como a classificação funciona</summary>
    <p><strong>Ganhos − descontos = total.</strong> Vitórias em partidas não somam pontos diretamente ao ranking.</p>
    <p>Campeão: 10 pts · Vice: 8 pts · 3º lugar: 6 pts · 4º lugar: 4 pts · Demais participantes: 2 pts.</p>
    <p>Cartão amarelo: −3 pts · Cartão vermelho: −5 pts. Os descontos entram imediatamente e podem deixar o total negativo.</p>
    <p>Os pontos de colocação só entram quando a final e a disputa de 3º lugar, quando houver, estiverem finalizadas. Apenas preencher o placar não encerra a partida.</p>
    <p>Desempate: maior saldo, mais vitórias e mais pontos marcados nas partidas. Igualdade em todos os critérios mantém a mesma posição. Cada nível de ensino tem seu próprio ranking.</p>
</details>
</div>
@endsection
