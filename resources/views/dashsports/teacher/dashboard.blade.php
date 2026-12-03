@extends('dashsports.teacher.layout')

@section('title', 'Dashboard do Professor')
@section('page-title', 'Dashboard administrativo')

@section('content')
<div class="row g-4 mb-4">
    @php($stats = [
        ['title' => 'Total de modalidades cadastradas', 'value' => $modalities->count(), 'icon' => 'bi-diagram-3', 'color' => 'bg-danger'],
        ['title' => 'Total de salas participantes', 'value' => $rooms->count(), 'icon' => 'bi-house-door', 'color' => 'bg-primary'],
        ['title' => 'Total de professores cadastrados', 'value' => $teachers, 'icon' => 'bi-person-badge', 'color' => 'bg-secondary'],
        ['title' => 'Total de alunos cadastrados', 'value' => $students, 'icon' => 'bi-people', 'color' => 'bg-success'],
        ['title' => 'Total de partidas realizadas', 'value' => $playedGames, 'icon' => 'bi-check-circle', 'color' => 'bg-success'],
        ['title' => 'Total de partidas pendentes', 'value' => $pendingGames, 'icon' => 'bi-hourglass-split', 'color' => 'bg-warning'],
    ])
    @foreach($stats as $stat)
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-soft h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="text-muted">{{ $stat['title'] }}</small>
                            <h3 class="mt-2 mb-0">{{ $stat['value'] }}</h3>
                        </div>
                        <div class="stat-icon {{ $stat['color'] }} text-white"><i class="bi {{ $stat['icon'] }}"></i></div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-soft">
            <div class="card-body">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <div>
                        <h5 class="mb-0">Ranking geral</h5>
                        <small class="text-muted">Alterne entre Fundamental II e Ensino Médio</small>
                    </div>
                    <div class="btn-group" role="group" aria-label="Alternar ranking geral">
                        <button type="button" class="btn btn-outline-danger btn-sm active" data-ranking-target="fundamental">Fund. II</button>
                        <button type="button" class="btn btn-outline-danger btn-sm" data-ranking-target="medio">Ensino Médio</button>
                    </div>
                </div>

                <div class="ranking-panel" data-ranking-panel="fundamental">
                    @include('dashsports.teacher.partials.room-ranking-table', ['items' => $rankings['Fundamental II'] ?? []])
                </div>
                <div class="ranking-panel d-none" data-ranking-panel="medio">
                    @include('dashsports.teacher.partials.room-ranking-table', ['items' => $rankings['Ensino Médio'] ?? []])
                </div>

                <div class="mt-3">
                    <a href="{{ route('dashsports.teacher.points') }}" class="btn btn-danger btn-sm">Entender pontos e classificação</a>
                    <a href="{{ route('dashsports.teacher.games') }}" class="btn btn-outline-danger btn-sm">Gerenciar partidas</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-soft">
            <div class="card-body">
                <h5 class="mb-3">Próximos jogos</h5>
                @forelse($nextGames as $game)
                    <div class="dashboard-item mb-2">
                        <div class="fw-semibold">{{ $game->modality?->name ?? 'Modalidade' }}</div>
                        <small class="text-muted">{{ $game->homeRoom?->name ?? 'Sala' }} x {{ $game->awayRoom?->name ?? 'Sala' }} · {{ $game->scheduled_at ? $game->scheduled_at->format('d/m H:i') : 'Sem horário' }}</small>
                        @if($game->tournament_id)
                            <div class="small text-muted">{{ $game->round_name }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted">Nenhum jogo cadastrado ainda.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card card-soft">
            <div class="card-body">
                <h5 class="mb-3">Pontuação por sala</h5>
                @foreach($rooms as $room)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-muted">
                            <span>{{ $room->name }}</span>
                            <span>{{ $room->students->count() }} alunos</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: {{ min(100, $room->students->count() * 10) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-soft">
            <div class="card-body">
                <h5 class="mb-3">Jogos por modalidade</h5>
                @foreach($modalities->take(6) as $modality)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small">
                            <span>{{ $modality->name }}</span>
                            <span>{{ $modality->rooms->count() }} salas</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card card-soft">
            <div class="card-body">
                <h5 class="mb-3">Últimos resultados lançados</h5>
                @forelse($games->take(5) as $game)
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span>{{ $game->modality?->name ?? 'Modalidade' }}</span>
                        <span class="text-muted">{{ $game->result ?? 'Pendente' }}</span>
                    </div>
                @empty
                    <div class="text-muted">Ainda não há resultados lançados.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-soft">
            <div class="card-body">
                <h5 class="mb-3">Atividade recente</h5>
                @forelse($activityLogs as $log)
                    <div class="dashboard-item mb-2">
                        <div class="fw-semibold">{{ $log->details }}</div>
                        <small class="text-muted">{{ $log->created_at->diffForHumans() }}</small>
                    </div>
                @empty
                    <div class="text-muted">Nenhuma ação registrada.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('[data-ranking-target]').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-ranking-target]').forEach(item => item.classList.remove('active'));
            document.querySelectorAll('[data-ranking-panel]').forEach(panel => panel.classList.add('d-none'));
            button.classList.add('active');
            document.querySelector(`[data-ranking-panel="${button.dataset.rankingTarget}"]`)?.classList.remove('d-none');
        });
    });
</script>
@endsection
