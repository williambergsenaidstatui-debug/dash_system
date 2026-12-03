<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acompanhar interclasse | Dash Esporte</title>
    <meta name="description" content="Resultados, próximos jogos e classificação das salas do interclasse. Acompanhe e torça pela sua turma, sem cadastro.">
    <link rel="icon" href="{{ asset('dashsports-assets/dashesporte.png') }}">
    <link rel="stylesheet" href="{{ asset('dashsports-assets/public.css') }}?v={{ filemtime(public_path('dashsports-assets/public.css')) }}">
    <script defer src="{{ asset('dashsports-assets/live.js') }}?v={{ filemtime(public_path('dashsports-assets/live.js')) }}"></script>
    <script defer src="{{ asset('dashsports-assets/public-brackets.js') }}?v={{ filemtime(public_path('dashsports-assets/public-brackets.js')) }}"></script>
</head>
<body>
<a class="skip" href="#content">Pular para o conteúdo</a>
<header><nav class="wrap"><a class="brand" href="{{ route('dashsports.home') }}"><img src="{{ asset('dashsports-assets/dashesporte.png') }}" alt="" width="38" height="38">Dash Esporte</a><div class="nav-links"><a href="#ranking">Classificação</a><a href="{{ route('dashsports.student.login') }}">Entrar</a></div></nav></header>
<main id="content" class="wrap">
    <nav class="level-filter" aria-label="Filtrar por nível de ensino">
        <strong>Acompanhar jogos</strong>
        @foreach(['' => 'Todos', 'EM' => 'Ensino Médio (EM)', 'EF' => 'Ensino Fundamental (EF)'] as $value => $label)
            <a href="{{ route('dashsports.public.dashboard', $value ? ['education_level' => $value] : []) }}" @if(($educationLevel ?? '') === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <section class="hero"><div class="hero-copy"><span class="eyebrow">INTERCLASSE · A ESCOLA TODA NA TORCIDA</span><h1>Cada jogo conta.<br>Torça pela sua sala.</h1><p>Confira os resultados, acompanhe os próximos confrontos e veja a classificação do campeonato.</p><div class="hero-links"><a href="#agenda">Ver próximos jogos</a><a href="#resultados">Últimos resultados</a></div></div><div class="court" aria-hidden="true"><span></span></div></section>
    <form class="filters" method="GET" action="{{ route('dashsports.public.dashboard') }}">
        @if($educationLevel)<input type="hidden" name="education_level" value="{{ $educationLevel }}">@endif
        <div><label for="room">Sua sala</label><select id="room" name="room_id"><option value="">Todas as salas</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected($selectedRoom?->id === $room->id)>{{ $room->name }} · {{ $room->level }}</option>@endforeach</select></div>
        <div><label for="modality">Modalidade</label><select id="modality" name="modality_id"><option value="">Todas as modalidades</option>@foreach($modalities as $modality)<option value="{{ $modality->id }}" @selected($modalityId === $modality->id)>{{ $modality->name }} · {{ $modality->category }} · {{ $modality->education_level }}</option>@endforeach</select></div>
        <button type="submit">Filtrar</button><a href="{{ route('dashsports.public.dashboard', $educationLevel ? ['education_level' => $educationLevel] : []) }}">Limpar</a>
    </form>
    <div id="publicResults" data-dashsports-live data-dashsports-live-preserve>
    <div class="update"><span>{{ $selectedRoom ? 'Acompanhando: '.$selectedRoom->name : 'Visão geral do interclasse' }}</span><span>Atualização automática · 15 s</span></div>
    <section class="metrics" aria-label="Estatísticas dos jogos filtrados">
        <article><span>Jogos encerrados</span><strong>{{ $statistics['completed'] }}</strong></article>
        <article><span>Próximos confrontos</span><strong>{{ $statistics['upcoming'] }}</strong></article>
        <article><span>Em andamento</span><strong>{{ $statistics['ongoing'] }}</strong></article>
    </section>
    <section id="campeoes" class="section"><div class="section-heading"><div><span class="eyebrow">QUEM LEVOU A TAÇA</span><h2>Campeões por modalidade</h2></div></div>
        <p class="explanation">Vencedores das finais encerradas{{ $selectedRoom ? ' nos campeonatos da sala selecionada' : '' }}. A pontuação por colocação aguarda também a disputa de 3º lugar, quando houver.</p>
        <div class="games">
            @forelse($champions as $champion)
                <article class="game">
                    <div class="game-top"><strong>{{ $champion['tournament']->modality?->name ?? 'Campeonato' }}</strong><span>Campeão</span></div>
                    <p class="game-category">{{ $champion['tournament']->modality?->category }} · {{ $champion['tournament']->modality?->education_level }}</p>
                    <p><strong>{{ $champion['room']->name }}</strong></p>
                    <p class="game-category">Final: {{ $champion['final']->homeRoom?->name }} {{ $champion['final']->home_score }} × {{ $champion['final']->away_score }} {{ $champion['final']->awayRoom?->name }}</p>
                    <a href="#tournament-{{ $champion['tournament']->id }}">Ver chave do campeonato</a>
                </article>
            @empty
                <p class="empty">Ainda não há campeões definidos para os filtros selecionados. Eles aparecerão após o encerramento das finais.</p>
            @endforelse
        </div>
    </section>
    @include('dashsports.public.brackets')
    @if($ongoingGames->isNotEmpty())
        <section class="section"><div class="section-heading"><h2>Em quadra agora</h2><span>Placar parcial</span></div><div class="games">@foreach($ongoingGames as $game) @include('dashsports.public.game', ['showScore' => true]) @endforeach</div></section>
    @endif
    <section id="agenda" class="section"><div class="section-heading"><div><span class="eyebrow">PREPARE A TORCIDA</span><h2>Próximos jogos</h2></div><span>{{ $upcomingGames->total() }} confrontos</span></div>
        <div class="games">@forelse($upcomingGames as $game) @include('dashsports.public.game', ['showScore' => false]) @empty <p class="empty">Nenhum jogo agendado para os filtros selecionados. Novos confrontos aparecerão aqui.</p> @endforelse</div>
        @include('dashsports.public.pagination', ['paginator' => $upcomingGames, 'anchor' => 'agenda'])
    </section>
    <section id="resultados" class="section"><div class="section-heading"><div><span class="eyebrow">APITO FINAL</span><h2>Últimos resultados</h2></div><span>{{ $results->total() }} jogos</span></div>
        <div class="games">@forelse($results as $game) @include('dashsports.public.game', ['showScore' => true]) @empty <p class="empty">Ainda não há resultados para os filtros selecionados.</p> @endforelse</div>
        @include('dashsports.public.pagination', ['paginator' => $results, 'anchor' => 'resultados'])
    </section>
    <section id="ranking" class="section"><div class="section-heading"><div><span class="eyebrow">CADA CONQUISTA SOMA</span><h2>Ranking das salas</h2></div></div>
        <p class="explanation">Classificação por nível de ensino{{ $modalityId ? ', na modalidade selecionada' : ', somando todas as modalidades' }}. A sala selecionada fica em destaque entre as demais do seu nível. Os pontos de classificação entram ao encerrar o campeonato, com descontos por cartões.</p>
        @forelse($rankings as $level => $rows)
        <div class="ranking"><h3>{{ $level }}</h3><div class="table-scroll" tabindex="0" role="region" aria-label="Classificação de {{ $level }}"><table><thead><tr><th scope="col">Posição</th><th scope="col">Sala</th><th scope="col">Pontos</th><th scope="col">Jogos</th><th scope="col">Vitórias</th><th scope="col">Empates</th><th scope="col">Derrotas</th><th scope="col">Saldo</th><th scope="col">Aproveitamento*</th></tr></thead><tbody>
            @foreach($rows as $row)<tr @class(['selected' => $selectedRoom?->id === $row['room']->id])><td>{{ $row['position'] ? $row['position'].'º' : '—' }}</td><th scope="row">{{ $row['room']->name }}</th><td><b>{{ $row['points'] }}</b></td><td>{{ $row['matches_played'] }}</td><td>{{ $row['wins'] }}</td><td>{{ $row['draws'] }}</td><td>{{ $row['losses'] }}</td><td>{{ $row['goal_difference'] }}</td><td>{{ $row['win_percentage'] !== null ? $row['win_percentage'].'%' : '—' }}</td></tr>@endforeach
        </tbody></table></div></div>
        @empty <p class="empty">As salas e suas classificações aparecerão aqui assim que forem cadastradas.</p> @endforelse
        <p class="explanation">*Percentual de vitórias nos jogos encerrados. Desempates: saldo, vitórias e pontos marcados nas partidas.</p>
    </section>
    </div>
</main><footer class="wrap">Dash Esporte · Interclasse <span>Acompanhe, respeite e torça junto.</span></footer>
</body>
</html>
