@extends('dashsports.teacher.layout')
@section('title', 'Pontos e classificação | Professor')
@section('page-title', 'Pontos e classificação')
@section('content')
<a href="{{ route('dashsports.teacher.dashboard') }}" class="btn btn-outline-secondary btn-sm mb-3">Voltar ao dashboard</a>
<div class="card card-soft mb-4"><div class="card-body">
    <h5>Como a classificação funciona</h5>
    <p><strong>Total = pontos por colocação − descontos por cartões.</strong> Vitórias em partidas não somam pontos diretamente ao ranking.</p>
    <p>Campeão: 10 pts · Vice: 8 pts · 3º lugar: 6 pts · 4º lugar: 4 pts · Demais participantes: 2 pts.</p>
    <p>Cartão amarelo: −3 pts · Cartão vermelho: −5 pts. Os descontos entram imediatamente, mesmo com o campeonato em andamento, e podem deixar o total negativo.</p>
    <p>Os pontos de colocação só entram quando a final e a disputa de 3º lugar, quando houver, estiverem <strong>finalizadas</strong>. Apenas preencher o placar não encerra a partida.</p>
    <p class="mb-0">Ordem de classificação: maior total, maior saldo, mais vitórias e mais pontos marcados nas partidas. Igualdade em todos esses critérios mantém a mesma posição. Cada nível de ensino tem seu próprio ranking.</p>
</div></div>
<form method="GET" action="{{ route('dashsports.teacher.points') }}" class="d-flex flex-wrap align-items-end gap-3 mb-4">
    <div><label for="pointsModality" class="form-label">Modalidade</label><select class="form-select" name="modality_id" id="pointsModality"><option value="">Geral · Todas as modalidades</option>@foreach($modalities as $modality)<option value="{{ $modality->id }}" @selected($modalityId === $modality->id)>{{ $modality->name }} · {{ $modality->category }} · {{ $modality->education_level }}</option>@endforeach</select></div>
    <button class="btn btn-danger">Filtrar</button>
</form>
<div id="teacherPoints" data-dashsports-live data-dashsports-live-preserve>
<p class="small text-muted">{{ $modalityId ? 'Pontuação da modalidade selecionada' : 'Pontuação geral, somando todas as modalidades' }} · Atualização automática a cada 15 segundos.</p>
@forelse($rankings as $level => $rows)
    <section class="mb-4">
        <h5>{{ $level }}</h5>
        @foreach($rows as $row)
            <article class="card card-soft mb-3"><div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <h5>{{ $row['position'] ? $row['position'].'º' : 'Sem posição' }} · {{ $row['room']->name }}</h5>
                    <strong>{{ $row['placement_points'] }} pts por colocação − {{ $row['card_penalty'] }} pts em cartões = {{ $row['points'] }} pts</strong>
                </div>
                <p class="mb-2">{{ $row['explanation'] }}</p>
                <p class="small text-muted">{{ $row['matches_played'] }} jogos · {{ $row['wins'] }} vitórias · {{ $row['draws'] }} empates · {{ $row['losses'] }} derrotas · Saldo: {{ $row['goal_difference'] }} · Pontos marcados nas partidas: {{ $row['goals_for'] }}</p>
                @if($row['pending']->isNotEmpty())
                    <div class="alert alert-warning">
                        <strong>Pontuação de colocação pendente</strong>
                        @foreach($row['pending'] as $tournament)
                            <div>{{ $tournament->modality?->name }} · {{ $tournament->modality?->category }} · Campeonato #{{ $tournament->id }}:
                            @php($decisive = $tournament->games->filter(fn ($game) => $game->is_third_place || ! $game->next_game_id)->where('status', '!=', 'finalized'))
                            @forelse($decisive as $game)
                                {{ $game->is_third_place ? 'Disputa de 3º lugar' : 'Final' }} ainda não finalizada{{ $loop->last ? '.' : ';' }}
                            @empty
                                Encerramento ainda não registrado; confira as partidas.
                            @endforelse
                            </div>
                        @endforeach
                    </div>
                @endif
                <details id="points-room-{{ $row['room']->id }}" data-dashsports-preserve>
                    <summary class="fw-semibold">Ver origem dos pontos e cartões ({{ $row['cards']->count() }})</summary>
                    <h6 class="mt-3">Pontos por campeonato</h6>
                    @forelse($row['placements'] as $placement)
                        <p>{{ $placement->tournament?->modality?->name }} · {{ $placement->tournament?->modality?->category }} · Campeonato #{{ $placement->tournament_id }} — {{ $placement->placement ? $placement->placement.'º lugar' : 'Participação' }}: <strong>+{{ $placement->points }} pts</strong></p>
                    @empty
                        <p class="text-muted">Nenhum ponto de colocação registrado neste filtro.</p>
                    @endforelse
                    <h6>Cartões que descontam pontos da sala</h6>
                    @forelse($row['cards'] as $card)
                        <div class="border-top py-3">
                            <strong>{{ $card->student?->name ?? 'Aluno não disponível' }}</strong> · {{ $card->card_type === 'red' ? 'Vermelho: −5 pts' : 'Amarelo: −3 pts' }}
                            <div class="small">{{ $card->game->modality?->name }} · {{ $card->game->modality?->category }} · Campeonato #{{ $card->game->tournament_id }} · {{ $card->game->round_name }} · Partida #{{ $card->game_id }}</div>
                            <div class="small">{{ $card->game->homeRoom?->name ?? 'A definir' }} × {{ $card->game->awayRoom?->name ?? 'A definir' }}@if($card->minute !== null) · Minuto {{ $card->minute }}@endif</div>
                            <div class="small">Motivo: {{ $card->description ?: 'Não informado no lançamento.' }}</div>
                        </div>
                    @empty
                        <p class="text-muted">Nenhum cartão com desconto neste filtro.</p>
                    @endforelse
                </details>
            </div></article>
        @endforeach
    </section>
@empty
    <p class="text-muted">Cadastre salas para acompanhar a classificação.</p>
@endforelse
</div>
@endsection
