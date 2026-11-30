@php($selectedRoom = old("scores.$index.room_id", $event?->room_id ?? $game->home_room_id))
@php($selectedStudent = old("scores.$index.student_id", $event?->student_id))

<div class="row g-3 align-items-end">
    <div class="col-md-3">
        <label class="form-label">Turma</label>
        <select name="scores[{{ $index }}][room_id]" class="form-select" data-room-select>
            <option value="{{ $game->home_room_id }}" {{ (int) $selectedRoom === (int) $game->home_room_id ? 'selected' : '' }}>{{ $game->homeRoom?->name }}</option>
            <option value="{{ $game->away_room_id }}" {{ (int) $selectedRoom === (int) $game->away_room_id ? 'selected' : '' }}>{{ $game->awayRoom?->name }}</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Jogador</label>
        <select name="scores[{{ $index }}][student_id]" class="form-select" data-player-select data-selected-student="{{ $selectedStudent }}" required>
            <option value="">Selecione uma turma</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Pontos</label>
        <input type="number" name="scores[{{ $index }}][points]" class="form-control" value="{{ old("scores.$index.points", $event?->points ?? 1) }}" min="1">
    </div>
    <div class="col-md-2">
        <label class="form-label">Minuto</label>
        <input type="text" name="scores[{{ $index }}][minute]" class="form-control" value="{{ old("scores.$index.minute", $event?->minute) }}" placeholder="05'">
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-outline-danger w-100" data-remove-score>&times;</button>
    </div>
    <div class="col-12">
        <input type="text" name="scores[{{ $index }}][description]" class="form-control" value="{{ old("scores.$index.description", $event?->description) }}" placeholder="Descrição opcional">
    </div>
</div>
