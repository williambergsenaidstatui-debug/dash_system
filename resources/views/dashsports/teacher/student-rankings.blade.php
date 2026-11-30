@extends('dashsports.teacher.layout')

@section('title', 'Ranking dos Alunos')
@section('page-title', 'Ranking dos Alunos')

@section('content')
<div class="card card-soft mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('dashsports.teacher.student-rankings') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Modalidade</label>
                <select name="modality_id" class="form-select">
                    <option value="">Todas</option>
                    @foreach($modalities as $modality)
                        <option value="{{ $modality->id }}" {{ (string)($filters['modality_id'] ?? '') === (string)$modality->id ? 'selected' : '' }}>{{ $modality->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Categoria</label>
                <select name="category" class="form-select">
                    <option value="">Todas</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" {{ ($filters['category'] ?? '') === $category ? 'selected' : '' }}>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nível</label>
                <select name="education_level" class="form-select">
                    <option value="">Todos</option>
                    @foreach($educationLevels as $level)
                        <option value="{{ $level }}" {{ ($filters['education_level'] ?? '') === $level ? 'selected' : '' }}>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn app-btn-primary w-100">Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-soft" id="studentRankingTable" data-dashsports-live>
    <div class="card-body">
        <h5 class="mb-3">Pontuação individual por modalidade</h5>
        @forelse($rankings as $modalityId => $items)
            @php
                $modality = $modalities->firstWhere('id', $modalityId);
                $scoreLabel = $modality?->scoring_unit === 'goals' ? 'Gols' : 'Pontos';
            @endphp
            <section class="mb-4">
                <h6 class="mb-2">{{ $modality?->name }} <span class="text-muted fw-normal">· ranking por {{ strtolower($scoreLabel) }}</span></h6>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Posição</th>
                                <th>Aluno</th>
                                <th>Sala</th>
                                <th>{{ $scoreLabel }}</th>
                                <th>Jogos</th>
                                <th>Média por jogo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}º</td>
                                    <td><strong>{{ $item['student']?->name }}</strong></td>
                                    <td>{{ $item['room']?->name }}</td>
                                    <td>{{ $item['total'] }}</td>
                                    <td>{{ $item['games_played'] }}</td>
                                    <td>{{ number_format((float) $item['average'], 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-muted">Nenhuma {{ strtolower($scoreLabel) }} individual registrada nesta modalidade.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <p class="text-muted mb-4">Nenhuma modalidade corresponde aos filtros.</p>
        @endforelse

        <hr class="my-4">
        <h5 class="mb-3">Pontuação das salas nos campeonatos</h5>
        <p class="small text-muted">A pontuação líquida já desconta cartões amarelos (3 pontos) e vermelhos (5 pontos) dos pontos conquistados por colocação.</p>
        @forelse($roomRankings as $ranking)
            <section class="mb-4">
                <h6 class="mb-2">{{ $ranking['modality']->name }}</h6>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Posição</th>
                                <th>Sala</th>
                                <th>Pontos por colocação</th>
                                <th>Cartões amarelos</th>
                                <th>Cartões vermelhos</th>
                                <th>Desconto</th>
                                <th>Pontuação líquida</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ranking['rooms'] as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}º</td>
                                    <td><strong>{{ $item['room']->name }}</strong></td>
                                    <td>{{ $item['placement_points'] }}</td>
                                    <td>{{ $item['yellow_cards'] }}</td>
                                    <td>{{ $item['red_cards'] }}</td>
                                    <td class="text-danger">−{{ $item['card_penalty'] }}</td>
                                    <td><strong>{{ $item['total'] }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-muted">Nenhuma sala vinculada a esta modalidade.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <p class="text-muted mb-0">Nenhuma modalidade corresponde aos filtros.</p>
        @endforelse
    </div>
</div>

@endsection
