@extends('dashsports.teacher.layout')

@section('title', 'Salas')
@section('page-title', 'Organização das salas')

@section('content')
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
        <div class="row g-3">
            @foreach($rooms as $room)
                <div class="col-md-6 col-lg-4">
                    <div class="dashboard-item h-100">
                        <div class="fw-semibold">{{ $room->name }}</div>
                        <div class="small text-muted">{{ $room->level }}</div>
                        <div class="small mt-2">{{ $room->description ?: 'Sala cadastrada para o campeonato.' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
