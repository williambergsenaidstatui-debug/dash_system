@extends('dashsports.teacher.layout')

@section('title', 'Registrar Pontuação Individual')
@section('page-title', 'Registrar Pontuação Individual')

@section('content')
<div class="card card-soft mb-4" id="currentScore" data-dashsports-live>
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
            <div>
                <h5 class="mb-1">{{ $game->modality?->name }}</h5>
                <p class="text-muted mb-0">{{ $game->homeRoom?->name }} x {{ $game->awayRoom?->name }} · Placar atual: {{ $game->home_score ?? 0 }} x {{ $game->away_score ?? 0 }}</p>
            </div>
            <a href="{{ route('dashsports.teacher.games') }}" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('dashsports.teacher.games.scores.store', $game) }}">
    @csrf
    <div class="card card-soft">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Lances da partida</h5>
                <button type="button" class="btn btn-outline-danger" id="addScore">Adicionar lance</button>
            </div>

            <div id="scoreRows" class="d-flex flex-column gap-3">
                @foreach($game->scoreEvents as $event)
                    <div class="score-row dashboard-item">
                        @include('dashsports.teacher.partials.score-row', ['index' => $loop->index, 'event' => $event, 'homeStudents' => $homeStudents, 'awayStudents' => $awayStudents, 'game' => $game])
                    </div>
                @endforeach
            </div>

            <template id="scoreTemplate">
                <div class="score-row dashboard-item">
                    @include('dashsports.teacher.partials.score-row', ['index' => '__INDEX__', 'event' => null, 'homeStudents' => $homeStudents, 'awayStudents' => $awayStudents, 'game' => $game])
                </div>
            </template>

            <div class="mt-4">
                <button class="btn app-btn-primary">Salvar pontuação</button>
            </div>
        </div>
    </div>
</form>

<script>
    const rows = document.getElementById('scoreRows');
    const template = document.getElementById('scoreTemplate');
    const addButton = document.getElementById('addScore');
    const studentsEndpoint = @json(route('dashsports.teacher.games.scores.students', [$game, '__ROOM__']));

    const populatePlayers = async (row) => {
        const roomSelect = row.querySelector('[data-room-select]');
        const playerSelect = row.querySelector('[data-player-select]');
        const roomId = roomSelect.value;
        const selectedStudent = playerSelect.dataset.selectedStudent;

        playerSelect.disabled = true;
        playerSelect.innerHTML = '<option value="">Carregando jogadores...</option>';

        if (!roomId) {
            playerSelect.innerHTML = '<option value="">Selecione uma turma</option>';
            return;
        }

        const response = await fetch(studentsEndpoint.replace('__ROOM__', roomId), {
            headers: {'X-Requested-With': 'XMLHttpRequest'},
        });
        const payload = await response.json();
        const students = payload.students || [];

        playerSelect.innerHTML = '<option value="">Selecione o jogador</option>';

        students.forEach(student => {
            const option = document.createElement('option');
            option.value = student.id;
            option.textContent = student.name;
            option.selected = String(student.id) === String(selectedStudent);
            playerSelect.appendChild(option);
        });

        playerSelect.disabled = students.length === 0;

        if (students.length === 0) {
            playerSelect.innerHTML = '<option value="">Nenhum aluno elegível nesta turma</option>';
        }
    };

    const initRow = (row) => {
        const roomSelect = row.querySelector('[data-room-select]');
        roomSelect.addEventListener('change', () => {
            const playerSelect = row.querySelector('[data-player-select]');
            playerSelect.dataset.selectedStudent = '';
            populatePlayers(row);
        });
        populatePlayers(row);
    };

    const addRow = () => {
        const index = rows.children.length;
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
        initRow(rows.lastElementChild);
    };

    addButton.addEventListener('click', addRow);
    rows.addEventListener('click', event => {
        if (event.target.matches('[data-remove-score]')) {
            event.target.closest('.score-row').remove();
        }
    });

    rows.querySelectorAll('.score-row').forEach(initRow);

    if (!rows.children.length) {
        addRow();
    }

</script>
@endsection
