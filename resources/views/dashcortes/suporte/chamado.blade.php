@extends($admin ? 'dashcortes.admin.layout' : 'dashcortes.painel-layout', ['secao' => 'suporte'])
@section('title', $chamado->assunto)
@unless($admin)
    @push('estilos')
        <link rel="stylesheet" href="{{ asset('dashcortes-assets/painel/admin.css') }}?v={{ filemtime(public_path('dashcortes-assets/painel/admin.css')) }}">
    @endpush
@endunless
@section('content')
    @php($situacoes = ['aberto' => 'Aberto', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'])
    @php($prioridades = ['normal' => 'Normal', 'alta' => 'Alta', 'urgente' => 'Urgente'])
    <div class="pilha">
        <div class="admin-acoes">
            <a class="botao secundario" href="{{ $admin ? route('dashcortes.admin.chamados') : route('dashcortes.painel.chamados', $loja) }}">Voltar aos chamados</a>
            @if($admin)<a class="botao secundario" href="{{ route('dashcortes.admin.lojas.show', $loja) }}">Ver loja</a>@endif
        </div>
        <div class="resumo admin-resumo">
            <section class="cartao pilha admin-texto">
                <div class="titulo-secao">
                    <h2>{{ $admin ? 'Conversa' : $chamado->assunto }}</h2>
                    <span class="situacao">{{ $situacoes[$chamado->status] }}</span>
                </div>
                <p class="ajuda">Chamado #{{ $chamado->id }} · {{ $loja->nome }} · Prioridade {{ mb_strtolower($prioridades[$chamado->prioridade]) }}</p>
                @foreach($mensagens->getCollection()->reverse() as $mensagem)
                    <article class="admin-evento">
                        <strong>{{ $mensagem->autor ?? 'Usuário' }}</strong>
                        <small class="ajuda">{{ \Carbon\Carbon::parse($mensagem->created_at)->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</small>
                        <p class="admin-mensagem">{{ $mensagem->mensagem }}</p>
                    </article>
                @endforeach
                @include('dashcortes.painel.paginacao', ['pagina' => $mensagens])
            </section>
            @if($admin || $chamado->status !== 'resolvido')
                <section class="cartao pilha">
                    <h2>Responder chamado</h2>
                    <form method="post" action="{{ $admin ? route('dashcortes.admin.chamados.responder', $chamado->id) : route('dashcortes.painel.chamados.mensagem', [$loja, $chamado->id]) }}" class="pilha">
                        @csrf
                        @if($admin)
                            @method('PATCH')
                            <label>Situação
                                <select name="status" required>
                                    @foreach($situacoes as $valor => $rotulo)
                                        <option value="{{ $valor }}" @selected(old('status', $chamado->status) === $valor)>{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Prioridade
                                <select name="prioridade" required>
                                    @foreach($prioridades as $valor => $rotulo)
                                        <option value="{{ $valor }}" @selected(old('prioridade', $chamado->prioridade) === $valor)>{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif
                        <label>Mensagem <textarea name="mensagem" rows="5" maxlength="4000" required>{{ old('mensagem') }}</textarea></label>
                        <button class="botao principal">Enviar resposta</button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
