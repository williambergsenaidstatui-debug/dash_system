@extends('dashsports.teacher.layout')

@section('title', 'Salas')
@section('page-title', 'Organização das salas')

@section('content')
<div class="mb-4">
    <a class="btn app-btn-primary" href="{{ route('dashsports.teacher.rooms.credentials') }}">Baixar PDF de todas as salas</a>
    <p class="small text-muted mt-2">Nome, e-mail e senha dos alunos, separados por sala. Senhas antigas indisponíveis podem ser redefinidas em Participantes.</p>
</div>
<div class="card card-soft mb-4">
    <div class="card-body">
        <h5 class="mb-3">Adicionar salas por nível de ensino</h5>
        <form method="POST" action="{{ route('dashsports.teacher.rooms.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nível</label>
                    <select name="level" class="form-select" required>
                        <option value="">Selecione</option>
                        @foreach($educationLevels as $level)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Sala</label>
                    <input type="text" name="name" class="form-control" placeholder="Ex.: 6ºA" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Descrição</label>
                    <input type="text" name="description" class="form-control" placeholder="Opcional">
                </div>
            </div>
            <div class="mt-3">
                <button class="btn app-btn-primary">Salvar sala</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-soft">
    <div class="card-body">
        <h5 class="mb-3">Salas organizadas automaticamente</h5>
        <p class="small text-muted">Exclua salas cadastradas por engano. Salas com alunos, partidas ou resultados vinculados precisam ter esses vínculos resolvidos primeiro.</p>
        <div class="row g-3">
            @foreach($rooms as $room)
                <div class="col-md-6 col-lg-4">
                    <div class="dashboard-item h-100">
                        <div class="fw-semibold">{{ $room->name }}</div>
                        <div class="small text-muted">{{ $room->level }}</div>
                        <a class="btn btn-sm btn-outline-secondary mt-2" href="{{ route('dashsports.teacher.rooms.credentials.show', $room) }}">Baixar PDF dos alunos</a>
                        <div class="small mt-2">{{ $room->description ?: 'Sala cadastrada para o campeonato.' }}</div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
                            <span class="small text-muted">{{ $room->students_count }} aluno(s)</span>
                            <form method="POST" action="{{ route('dashsports.teacher.rooms.destroy', $room) }}"
                                data-delete-title="Excluir a sala {{ $room->name }}?"
                                data-delete-text="A sala será removida das modalidades em que foi inscrita. Esta ação não pode ser desfeita."
                                data-delete-confirm="Sim, excluir sala">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Excluir sala {{ $room->name }}">Excluir sala</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
