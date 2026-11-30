@extends('dashsports.teacher.layout')

@section('title', 'Participantes das Modalidades')
@section('page-title', 'Participantes das Modalidades')

@section('content')
@if(session('new_student_credentials'))
    <div class="alert alert-success">
        <h6 class="alert-heading">Credenciais temporárias para {{ session('new_student_credentials.name') }}</h6>
        <div>E-mail: <code>{{ session('new_student_credentials.email') }}</code></div>
        <div>Senha inicial: <code>{{ session('new_student_credentials.password') }}</code></div>
        <small>Copie e entregue estas credenciais ao aluno. A senha será exibida somente agora.</small>
    </div>
@endif

<div class="card card-soft mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('dashsports.teacher.participants') }}" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Sala</label>
                <select name="room_id" class="form-select" onchange="this.form.submit()">
                    @foreach($rooms as $room)
                        <option value="{{ $room->id }}" {{ $selectedRoom?->id === $room->id ? 'selected' : '' }}>{{ $room->name }} · {{ $room->level }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn app-btn-primary">Carregar alunos</button>
            </div>
        </form>
    </div>
</div>

<div class="card card-soft mb-4">
    <div class="card-body">
        <h5 class="mb-1">Cadastrar aluno</h5>
        <p class="text-muted">Selecione a sala e o gênero para mostrar apenas modalidades compatíveis.</p>
        <form method="POST" action="{{ route('dashsports.teacher.participants.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-lg-4">
                    <label class="form-label">Nome</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255">
                </div>
                <div class="col-lg-3">
                    <label class="form-label">Sala</label>
                    <select name="room_id" id="newStudentRoom" class="form-select" required>
                        <option value="">Selecione</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" {{ (string) old('room_id', $selectedRoom?->id) === (string) $room->id ? 'selected' : '' }}>{{ $room->name }} · {{ $room->level }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="form-label">Gênero</label>
                    <select name="gender" id="newStudentGender" class="form-select" required>
                        <option value="">Selecione</option>
                        <option value="Masculino" {{ old('gender') === 'Masculino' ? 'selected' : '' }}>Masculino</option>
                        <option value="Feminino" {{ old('gender') === 'Feminino' ? 'selected' : '' }}>Feminino</option>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">Modalidades</label>
                <div id="newStudentModalities" class="row g-2">
                    <div class="col-12 text-muted">Selecione a sala e o gênero.</div>
                </div>
            </div>
            <button class="btn app-btn-primary mt-3">Cadastrar aluno e gerar credenciais</button>
        </form>
    </div>
</div>

@if($selectedRoom)
    <form method="POST" action="{{ route('dashsports.teacher.participants.sync') }}">
        @csrf
        <input type="hidden" name="room_id" value="{{ $selectedRoom->id }}">

        <div class="card card-soft">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="mb-1">{{ $selectedRoom->name }}</h5>
                        <p class="text-muted mb-0">Marque as modalidades em que cada aluno participa.</p>
                    </div>
                    <button class="btn app-btn-primary">Salvar participantes</button>
                </div>

                @if($modalities->isEmpty())
                    <div class="alert alert-warning">Nenhuma modalidade disponível para esta sala.</div>
                @endif

                <div class="row g-3">
                    @forelse($students as $student)
                        <div class="col-lg-6">
                            <div class="dashboard-item h-100">
                                <div class="fw-semibold mb-2">{{ $student->name }}</div>
                                <label class="form-label small mb-1">Gênero</label>
                                <select name="genders[{{ $student->id }}]" class="form-select form-select-sm mb-2" data-student-gender required>
                                    <option value="">Selecione</option>
                                    <option value="Masculino" {{ old("genders.$student->id", $student->gender) === 'Masculino' ? 'selected' : '' }}>Masculino</option>
                                    <option value="Feminino" {{ old("genders.$student->id", $student->gender) === 'Feminino' ? 'selected' : '' }}>Feminino</option>
                                </select>
                                <div class="row g-2">
                                    @foreach($modalities as $modality)
                                        <div class="col-sm-6 student-modality-option" data-category="{{ $modality->category }}">
                                            <div class="form-check border rounded p-2">
                                                <input class="form-check-input" type="checkbox" name="students[{{ $student->id }}][]" value="{{ $modality->id }}" id="student-{{ $student->id }}-modality-{{ $modality->id }}" {{ $student->modalities->contains('id', $modality->id) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="student-{{ $student->id }}-modality-{{ $modality->id }}">{{ $modality->name }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-info mb-0">Nenhum aluno cadastrado nesta sala.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </form>
@endif

<script>
    const enrollmentOptions = @json($enrollmentOptions);
    const studentRoom = document.getElementById('newStudentRoom');
    const studentGender = document.getElementById('newStudentGender');
    const studentModalities = document.getElementById('newStudentModalities');

    const renderEligibleModalities = () => {
        studentModalities.replaceChildren();
        const room = enrollmentOptions[studentRoom.value];
        const gender = studentGender.value;
        if (!room || !gender) {
            studentModalities.appendChild(Object.assign(document.createElement('div'), {
                className: 'col-12 text-muted',
                textContent: 'Selecione a sala e o gênero.',
            }));
            return;
        }

        const eligible = room.modalities.filter(modality =>
            modality.education_level === room.level && (modality.category === 'Misto' || modality.category === gender)
        );
        if (!eligible.length) {
            studentModalities.appendChild(Object.assign(document.createElement('div'), {
                className: 'col-12 text-muted',
                textContent: 'Não há modalidades compatíveis com esta sala e gênero.',
            }));
            return;
        }

        eligible.forEach(modality => {
            const column = document.createElement('div');
            column.className = 'col-sm-6 col-lg-4';
            const wrapper = document.createElement('div');
            wrapper.className = 'form-check border rounded p-2';
            const input = document.createElement('input');
            input.className = 'form-check-input';
            input.type = 'checkbox';
            input.name = 'modality_ids[]';
            input.value = modality.id;
            input.id = `new-student-modality-${modality.id}`;
            const label = document.createElement('label');
            label.className = 'form-check-label';
            label.htmlFor = input.id;
            label.textContent = modality.name;
            wrapper.append(input, label);
            column.appendChild(wrapper);
            studentModalities.appendChild(column);
        });
    };

    studentRoom.addEventListener('change', renderEligibleModalities);
    studentGender.addEventListener('change', renderEligibleModalities);
    renderEligibleModalities();

    document.querySelectorAll('[data-student-gender]').forEach(select => {
        const syncStudentModalities = () => {
            const gender = select.value;
            const studentCard = select.closest('.dashboard-item');
            studentCard.querySelectorAll('.student-modality-option').forEach(option => {
                const eligible = option.dataset.category === 'Misto' || option.dataset.category === gender;
                option.classList.toggle('d-none', !eligible);
                if (!eligible) option.querySelector('input').checked = false;
            });
        };
        select.addEventListener('change', syncStudentModalities);
        syncStudentModalities();
    });
</script>
@endsection
