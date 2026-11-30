@extends('dashsports.teacher.layout')

@section('title', 'Modalidades')
@section('page-title', 'Modalidades esportivas')

@section('content')
<div class="card card-soft mb-4">
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
            <div>
                <h5 class="mb-1">Nova modalidade</h5>
                <p class="text-muted mb-0">Informe a modalidade, categoria, ensino e salas participantes.</p>
            </div>

        </div>

        <form method="POST" action="{{ route('dashsports.teacher.modalities.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-lg-4">
                    <label class="form-label">Nome da modalidade</label>
                    <input type="text" name="name" class="form-control" list="modalitySuggestions" placeholder="Ex.: Futsal Masculino" required>
                    <datalist id="modalitySuggestions">
                        @foreach($predefinedModalities as $item)
                            <option value="{{ $item['name'] }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-lg-3">
                    <label class="form-label">Categoria</label>
                    <div class="btn-group w-100" role="group">
                        @foreach($categories as $category)
                            <input type="radio" class="btn-check" name="category" id="cat-{{ $loop->index }}" value="{{ $category }}" {{ $loop->first ? 'checked' : '' }}>
                            <label class="btn btn-outline-danger" for="cat-{{ $loop->index }}">{{ $category }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-2">
                    <label class="form-label">Nível de ensino</label>
                    <select name="education_level" id="educationLevel" class="form-select" required>
                        <option value="">Selecione</option>
                        @foreach($educationLevels as $level)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="form-label">Descrição</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Descreva a modalidade"></textarea>
                </div>
                <div class="col-lg-3">
                    <label class="form-label">Pontuação individual?</label>
                    <select name="has_individual_scoring" class="form-select">
                        <option value="1">Sim</option>
                        <option value="0">Não</option>
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="form-label">O que soma no placar?</label>
                    <select name="scoring_unit" class="form-select">
                        <option value="goals">Gols</option>
                        <option value="points" selected>Pontos</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="form-label">Salas participantes</label>
                <p class="text-muted small mb-2">Escolha pelo menos duas salas do nível selecionado.</p>
                <div class="row g-2" id="roomCheckboxes">
                    @forelse($roomOptions as $room)
                        <div class="col-sm-6 col-lg-3 room-option" data-level="{{ $room['level'] }}" style="display:none;">
                            <div class="form-check border rounded p-2">
                                <input class="form-check-input" type="checkbox" name="room_ids[]" value="{{ $room['id'] }}" id="room-{{ $room['id'] }}">
                                <label class="form-check-label" for="room-{{ $room['id'] }}">{{ $room['name'] }}</label>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-warning mb-0">Cadastre salas antes de criar modalidades.</div>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-4">
                <button class="btn app-btn-primary">Salvar modalidade</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-soft">
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
            <h5 class="mb-0">Modalidades cadastradas</h5>
            <input type="text" class="form-control w-auto" placeholder="Pesquisar">
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Categoria</th>
                        <th>Ensino</th>
                        <th>Salas</th>
                        <th>Pontuação individual</th>
                        <th>Placar por</th>
                        <th>Descrição</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modalities as $modality)
                        <tr>
                            <td>
                                <strong>{{ $modality->name }}</strong>
                                <div class="small text-muted">{{ $modality->identifier }}</div>
                            </td>
                            <td>{{ $modality->category ?? 'Misto' }}</td>
                            <td>{{ $modality->education_level ?? 'Fundamental II' }}</td>
                            <td>
                                <span class="badge text-bg-light">{{ $modality->rooms->count() }} salas</span>
                                <div class="small text-muted">{{ $modality->rooms->pluck('name')->join(', ') ?: 'Nenhuma sala vinculada' }}</div>
                            </td>
                            <td>{{ $modality->has_individual_scoring ? 'Sim' : 'Não' }}</td>
                            <td>{{ $modality->scoring_unit === 'goals' ? 'Gols' : 'Pontos' }}</td>
                            <td>{{ Str::limit($modality->description ?? 'Sem descrição', 60) }}</td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal{{ $modality->id }}">Editar</button>
                                <form method="POST" action="{{ route('dashsports.teacher.modalities.destroy', $modality) }}" class="d-inline" data-delete-title="Excluir modalidade?" data-delete-text="Esta ação não pode ser desfeita." data-delete-confirm="Sim, excluir modalidade">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Excluir</button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editModal{{ $modality->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('dashsports.teacher.modalities.update', $modality) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Editar {{ $modality->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Nome da modalidade</label>
                                                    <input type="text" name="name" class="form-control" value="{{ $modality->name }}" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Categoria</label>
                                                    <select name="category" class="form-select">
                                                        @foreach($categories as $category)
                                                            <option value="{{ $category }}" {{ ($modality->category ?? 'Misto') === $category ? 'selected' : '' }}>{{ $category }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Nível de ensino</label>
                                                    <select name="education_level" class="form-select js-edit-level" data-modal="{{ $modality->id }}">
                                                        @foreach($educationLevels as $level)
                                                            <option value="{{ $level }}" {{ ($modality->education_level ?? 'Fundamental II') === $level ? 'selected' : '' }}>{{ $level }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Ativa</label>
                                                    <select name="is_active" class="form-select">
                                                        <option value="1" {{ $modality->is_active ? 'selected' : '' }}>Ativa</option>
                                                        <option value="0" {{ !$modality->is_active ? 'selected' : '' }}>Inativa</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Pontuação individual?</label>
                                                    <select name="has_individual_scoring" class="form-select">
                                                        <option value="1" {{ $modality->has_individual_scoring ? 'selected' : '' }}>Sim</option>
                                                        <option value="0" {{ !$modality->has_individual_scoring ? 'selected' : '' }}>Não</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">O que soma no placar?</label>
                                                    <select name="scoring_unit" class="form-select">
                                                        <option value="goals" {{ $modality->scoring_unit === 'goals' ? 'selected' : '' }}>Gols</option>
                                                        <option value="points" {{ $modality->scoring_unit !== 'goals' ? 'selected' : '' }}>Pontos</option>
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Descrição</label>
                                                    <textarea name="description" class="form-control" rows="3">{{ $modality->description }}</textarea>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Salas participantes</label>
                                                    <div class="row g-2">
                                                        @foreach($roomOptions as $room)
                                                            <div class="col-sm-6 col-lg-3 edit-room-option edit-room-option-{{ $modality->id }}" data-level="{{ $room['level'] }}">
                                                                <div class="form-check border rounded p-2">
                                                                    <input class="form-check-input" type="checkbox" name="room_ids[]" value="{{ $room['id'] }}" id="edit-room-{{ $modality->id }}-{{ $room['id'] }}" {{ $modality->rooms->contains('id', $room['id']) ? 'checked' : '' }}>
                                                                    <label class="form-check-label" for="edit-room-{{ $modality->id }}-{{ $room['id'] }}">{{ $room['name'] }}</label>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                            <button class="btn app-btn-primary">Salvar alterações</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const toggleRoomOptions = (level, selector) => {
        document.querySelectorAll(selector).forEach(item => {
            const visible = item.dataset.level === level;
            item.style.display = visible ? 'block' : 'none';
            const input = item.querySelector('input[type="checkbox"]');
            if (!visible && input) {
                input.checked = false;
            }
        });
    };

    const educationLevel = document.getElementById('educationLevel');
    educationLevel.addEventListener('change', function () {
        toggleRoomOptions(this.value, '.room-option');
    });

    document.querySelectorAll('.js-edit-level').forEach(select => {
        const selector = `.edit-room-option-${select.dataset.modal}`;
        toggleRoomOptions(select.value, selector);
        select.addEventListener('change', function () {
            toggleRoomOptions(this.value, selector);
        });
    });
</script>
@endsection
