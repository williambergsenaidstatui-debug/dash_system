<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Acesso dos alunos por sala</title>
    <style>
        @page { margin: 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #202530; font-size: 11px; }
        h1 { font-size: 21px; margin: 0 0 8px; }
        h2 { font-size: 17px; margin-bottom: 4px; }
        .room { page-break-before: always; }
        .room:first-child { page-break-before: auto; }
        .meta { color: #596170; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { background: #edf0f4; text-align: left; }
        th, td { padding: 9px; border: 1px solid #ccd2da; overflow-wrap: anywhere; word-wrap: break-word; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .note { font-size: 10px; color: #596170; }
    </style>
</head>
<body>
@forelse($groups as $group)
    <section class="room">
        <h1>Dash Esporte | Acesso dos alunos</h1>
        <h2>{{ $group['name'] }}</h2>
        <p class="meta">{{ $group['level'] }} | {{ $group['students']->count() }} aluno(s)</p>
        <table>
            <thead><tr><th style="width: 30%">Nome</th><th style="width: 38%">E-mail</th><th style="width: 32%">Senha</th></tr></thead>
            <tbody>
            @forelse($group['students'] as $student)
                <tr><td>{{ $student->name }}</td><td>{{ $student->email }}</td><td>{{ $student->pdf_password }}</td></tr>
            @empty
                <tr><td colspan="3">Nenhum aluno cadastrado nesta sala.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="note">Uso restrito à organização. Entregue a cada aluno somente seus próprios dados de acesso.</p>
    </section>
@empty
    <h1>Dash Esporte | Acesso dos alunos</h1>
    <p>Nenhuma sala ou aluno cadastrado.</p>
@endforelse
</body>
</html>
