@php($disponivel = $loja->estaDisponivel())
<section class="metricas" aria-label="Indicadores da loja">
    <article class="cartao metrica"><span>Receita paga no mês</span><strong>R$ {{ number_format($receita_mes_centavos / 100, 2, ',', '.') }}</strong><small>Mês anterior · R$ {{ number_format($receita_mes_anterior_centavos / 100, 2, ',', '.') }}</small></article>
    <article class="cartao metrica"><span>Agendamentos no mês</span><strong>{{ $totais_status->sum() }}</strong><small>{{ $totais_status->get('confirmado', 0) }} confirmados</small></article>
    <a class="cartao metrica" href="{{ route('dashcortes.painel.gestao', [$loja, 'servicos']) }}"><span>Serviços ativos <span aria-hidden="true">↗</span></span><strong>{{ $loja->servicos_ativos }}</strong><small>Gerenciar serviços</small></a>
    <a class="cartao metrica" href="{{ route('dashcortes.painel.gestao', [$loja, 'equipe']) }}"><span>Profissionais ativos <span aria-hidden="true">↗</span></span><strong>{{ $loja->profissionais_ativos }}</strong><small>Gerenciar equipe</small></a>
</section>

<div class="resumo">
    <div class="pilha">
        <section class="cartao">
            <div class="titulo-secao"><h2>Agenda de hoje</h2><time datetime="{{ now('America/Sao_Paulo')->toDateString() }}">{{ now('America/Sao_Paulo')->format('d/m/Y') }}</time></div>
            @include('dashcortes.painel.lista-agenda', ['reservas' => $agenda, 'vazio' => 'Nenhum atendimento para hoje.', 'mostrarData' => false])
        </section>
        <section class="cartao">
            <h2>Próximos agendamentos</h2>
            @include('dashcortes.painel.lista-agenda', ['reservas' => $proximos, 'vazio' => 'Nenhum agendamento confirmado para os próximos dias.', 'mostrarData' => true])
        </section>
    </div>
    <section class="cartao cartao-vitrine">
        <div class="titulo-secao">
            <h2>Vitrine da loja</h2>
            <span class="situacao @if($disponivel) ativa @endif">{{ $disponivel ? 'No ar' : ($loja->publicado ? 'Indisponível' : 'Fora do ar') }}</span>
        </div>
        <div class="mini-vitrine">
            @if($capa = $loja->capaDaVitrine()) <img src="{{ $capa }}" alt=""> @endif
            <strong>{{ $loja->nome }}</strong>
        </div>
        <a class="botao secundario largura-total" href="{{ route('dashcortes.painel.gestao', [$loja, 'vitrine']) }}">Editar vitrine</a>
        @if($disponivel)
            <div class="compartilhar">
                <label for="link-publico">Link de agendamento</label>
                <div class="linha-link">
                    <input id="link-publico" type="url" value="{{ route('dashcortes.lojas.show', $loja) }}" readonly>
                    <button class="botao secundario" type="button" id="copiar-link">Copiar link</button>
                </div>
                <p class="ajuda" role="status" id="copiar-status"></p>
            </div>
        @elseif($loja->publicado)
            <p class="ajuda">Confira a situação da conta e da assinatura.</p>
        @endif
        <form class="publicacao" method="post" action="{{ route('dashcortes.painel.loja', $loja) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="publicado" value="{{ $loja->publicado ? 0 : 1 }}">
            <button class="botao {{ $loja->publicado ? 'discreto' : 'principal largura-total' }}">{{ $loja->publicado ? 'Tirar página do ar' : 'Publicar página' }}</button>
        </form>
    </section>
</div>
