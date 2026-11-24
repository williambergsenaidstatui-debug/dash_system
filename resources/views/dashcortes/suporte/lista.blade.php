@extends($loja ? 'dashcortes.painel-layout' : 'dashcortes.admin.layout', ['secao' => 'suporte'])
@section('title', 'Chamados de suporte')
@if($loja)
    @push('estilos')
        <link rel="stylesheet" href="{{ asset('dashcortes-assets/painel/admin.css') }}?v={{ filemtime(public_path('dashcortes-assets/painel/admin.css')) }}">
    @endpush
@endif
@section('content')
    @php($situacoes = ['aberto' => 'Aberto', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'])
    @php($prioridades = ['normal' => 'Normal', 'alta' => 'Alta', 'urgente' => 'Urgente'])
    <div class="pilha">
        @if($loja)
            <details class="cartao admin-liberacao" @if($errors->hasAny(['assunto', 'mensagem'])) open @endif>
                <summary>Abrir chamado</summary>
                <form method="post" action="{{ route('dashcortes.painel.chamados.store', $loja) }}" class="pilha">
                    @csrf
                    <label>Assunto <input name="assunto" value="{{ old('assunto') }}" maxlength="255" required></label>
                    <label>Descreva o problema <textarea name="mensagem" rows="4" maxlength="4000" required>{{ old('mensagem') }}</textarea></label>
                    <button class="botao principal">Enviar chamado</button>
                </form>
            </details>
        @endif
        <section class="cartao pilha">
            <div class="titulo-secao"><h2>{{ $loja ? 'Meus chamados' : 'Fila de atendimento' }}</h2><span>{{ $chamados->total() }} {{ $chamados->total() === 1 ? 'encontrado' : 'encontrados' }}</span></div>
            <form method="get" class="admin-filtro">
                @if(!$loja && request('loja_id'))
                    <input type="hidden" name="loja_id" value="{{ request('loja_id') }}">
                @endif
                <label>Situação
                    <select name="status">
                        <option value="">Todas</option>
                        @foreach($situacoes as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(request('status') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="botao secundario">Filtrar</button>
                @if(!$loja && request('loja_id'))<a class="botao discreto" href="{{ route('dashcortes.admin.chamados') }}">Ver todas as lojas</a>@endif
            </form>
            @if($chamados->isEmpty())
                <p class="estado-vazio">Nenhum chamado encontrado.</p>
            @else
                <div class="admin-tabela"><table role="table">
                    <thead role="rowgroup"><tr role="row"><th scope="col">Assunto</th><th scope="col">Situação</th><th scope="col">Prioridade</th><th scope="col">Última atividade</th><th scope="col">Ação</th></tr></thead>
                    <tbody role="rowgroup">
                        @foreach($chamados as $chamado)
                            <tr role="row">
                                <td role="cell"><strong>#{{ $chamado->id }} · {{ $chamado->assunto }}</strong>@if(!$loja)<small>{{ $chamado->loja_nome }}</small>@endif</td>
                                <td role="cell"><span class="admin-rotulo" aria-hidden="true">Situação</span><span @class(['situacao', 'ativa' => $chamado->status === 'resolvido'])>{{ $situacoes[$chamado->status] }}</span></td>
                                <td role="cell"><span class="admin-rotulo" aria-hidden="true">Prioridade</span>{{ $prioridades[$chamado->prioridade] }}</td>
                                <td role="cell"><span class="admin-rotulo" aria-hidden="true">Última atividade</span>{{ \Carbon\Carbon::parse($chamado->updated_at)->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                                <td role="cell"><a class="botao secundario" href="{{ $loja ? route('dashcortes.painel.chamados.show', [$loja, $chamado->id]) : route('dashcortes.admin.chamados.show', $chamado->id) }}">Ver chamado</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
            @include('dashcortes.painel.paginacao', ['pagina' => $chamados])
        </section>
    </div>
@endsection
