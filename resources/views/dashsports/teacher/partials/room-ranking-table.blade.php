<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>Posição</th>
                <th>Sala</th>
                <th>Jogos</th>
                <th>Vitórias</th>
                <th>Empates</th>
                <th>Derrotas</th>
                <th>Saldo</th>
                <th>Pontuação</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item['position'] ? $item['position'].'º' : '—' }}</td>
                    <td>
                        <strong>{{ $item['room']->name }}</strong>
                        <div class="small text-muted">{{ $item['room']->level }}</div>
                    </td>
                    <td>{{ $item['matches_played'] }}</td>
                    <td>{{ $item['wins'] }}</td>
                    <td>{{ $item['draws'] }}</td>
                    <td>{{ $item['losses'] }}</td>
                    <td>{{ $item['goal_difference'] }}</td>
                    <td><span class="badge bg-danger rounded-pill">{{ $item['points'] }} pts</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-muted">Nenhuma sala encontrada para este nível.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
