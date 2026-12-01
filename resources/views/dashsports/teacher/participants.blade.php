@extends('dashsports.teacher.layout')

@section('title', 'Participantes das Modalidades')
@section('page-title', 'Participantes das Modalidades')

@section('content')
@if(session('new_student_credentials'))
    <div class="alert alert-success">
        <h6 class="alert-heading">Credenciais de acesso de {{ session('new_student_credentials.name') }}</h6>
        <div>E-mail: <code>{{ session('new_student_credentials.email') }}</code></div>
        <div>Senha definida: <code>{{ session('new_student_credentials.password') }}</code></div>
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
            <div class="row g-3 mt-1">
                <div class="col-lg-4">
                    <label for="studentEmail" class="form-label">E-mail de acesso (Gmail ou outro)</label>
                    <input id="studentEmail" type="email" name="email" class="form-control" value="{{ old('email') }}" maxlength="255" autocomplete="off">
                    <small class="text-muted">Opcional. Se vazio, o sistema gera um login para o aluno.</small>
                </div>
                <div class="col-lg-4">
                    <label for="initialPassword" class="form-label">Definir senha inicial</label>
                    <input id="initialPassword" type="password" name="password" class="form-control" minlength="8" maxlength="72" autocomplete="new-password">
                    <small class="text-muted">Mínimo de 8 caracteres. Se vazio, uma senha será gerada.</small>
                </div>
                <div class="col-lg-4">
                    <label for="initialPasswordConfirmation" class="form-label">Confirmar senha</label>
                    <input id="initialPasswordConfirmation" type="password" name="password_confirmation" class="form-control" minlength="8" maxlength="72" autocomplete="new-password">
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-toggle-password="initialPassword,initialPasswordConfirmation" aria-pressed="false">Mostrar senha</button>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">Modalidades</label>
                <div id="newStudentModalities" class="row g-2">
                    <div class="col-12 text-muted">Selecione a sala e o gênero.</div>
                </div>
            </div>
            <button class="btn app-btn-primary mt-3">Cadastrar aluno</button>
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
                                <div class="small text-break mb-2">E-mail de acesso: <strong>{{ $student->email }}</strong></div>
                                <div class="small text-muted mb-2">A senha atual não pode ser consultada. Defina uma nova se necessário.</div>
                                <button type="button" class="btn btn-sm btn-outline-danger mb-3" data-bs-toggle="modal" data-bs-target="#studentPassword{{ $student->id }}">Definir / alterar senha</button>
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
    @foreach($students as $student)
        <div class="modal fade" id="studentPassword{{ $student->id }}" tabindex="-1" aria-labelledby="studentPasswordTitle{{ $student->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('dashsports.teacher.participants.password', $student) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="studentPasswordTitle{{ $student->id }}">Alterar senha de {{ $student->name }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-break">E-mail: <strong>{{ $student->email }}</strong></p>
                        <p class="small text-muted">A senha anterior será substituída. A nova senha será exibida uma vez após salvar para você entregar ao aluno.</p>
                        <label class="form-label" for="password{{ $student->id }}">Nova senha</label>
                        <input id="password{{ $student->id }}" name="password" type="password" class="form-control mb-3" required minlength="8" maxlength="72" autocomplete="new-password">
                        <label class="form-label" for="passwordConfirmation{{ $student->id }}">Confirmar nova senha</label>
                        <input id="passwordConfirmation{{ $student->id }}" name="password_confirmation" type="password" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password">
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-3" data-toggle-password="password{{ $student->id }},passwordConfirmation{{ $student->id }}" aria-pressed="false">Mostrar senha</button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn app-btn-primary">Salvar nova senha</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif

<script>
    document.querySelectorAll('[data-toggle-password]').forEach(button => {
        button.addEventListener('click', () => {
            const show = button.getAttribute('aria-pressed') !== 'true';
            button.dataset.togglePassword.split(',').forEach(id => document.getElementById(id).type = show ? 'text' : 'password');
            button.setAttribute('aria-pressed', String(show));
            button.textContent = show ? 'Ocultar senha' : 'Mostrar senha';
        });
    });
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
