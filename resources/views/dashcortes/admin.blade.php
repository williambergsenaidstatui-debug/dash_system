@extends('dashcortes.admin.layout')
@section('title', 'Estabelecimentos')
@section('content')
    <section class="metricas" aria-label="Resumo da plataforma">
        <div class="cartao metrica"><span>Estabelecimentos</span><strong>{{ $total_lojas }}</strong><small>{{ $lojas_ativas }} {{ $lojas_ativas === 1 ? 'ativo' : 'ativos' }}</small></div>
        <div class="cartao metrica"><span>Vitrines publicadas</span><strong>{{ $lojas_publicadas }}</strong></div>
        <a class="cartao metrica" href="{{ route('dashcortes.admin.chamados') }}"><span>Chamados pendentes</span><strong>{{ $chamados_pendentes }}</strong></a>
        @can('dashcortes.administrar')
            <div class="cartao metrica"><span>Assinaturas recebidas pelo Asaas</span><strong>R$ {{ number_format($receita_assinaturas_centavos / 100, 2, ',', '.') }}</strong></div>
        @endcan
    </section>

    <section class="cartao pilha" aria-labelledby="lista-lojas">
        <div class="titulo-secao"><h2 id="lista-lojas">Lojas cadastradas</h2><span>{{ $lojas->total() }} {{ $lojas->total() === 1 ? 'encontrada' : 'encontradas' }}</span></div>
        <form method="get" action="{{ route('dashcortes.admin.index') }}" class="admin-filtro">
            <label>Buscar por loja, responsável ou e-mail
                <input type="search" name="busca" value="{{ request('busca') }}" maxlength="100" placeholder="Nome da loja, endereço ou e-mail">
            </label>
            <button class="botao principal">Buscar</button>
            @if(filled(request('busca')))<a class="botao discreto" href="{{ route('dashcortes.admin.index') }}">Limpar</a>@endif
        </form>
        @if($lojas->isEmpty())
            <p class="estado-vazio">Nenhum estabelecimento encontrado.</p>
        @else
            <div class="admin-tabela">
                <table role="table">
                    <thead role="rowgroup"><tr role="row"><th scope="col">Estabelecimento</th><th scope="col">Responsável</th><th scope="col">Situação da loja</th><th scope="col">Assinatura</th><th scope="col">Ação</th></tr></thead>
                    <tbody role="rowgroup">
                        @foreach($lojas as $loja)
                            <tr role="row">
                                <td role="cell"><strong>{{ $loja->nome }}</strong><small>/{{ $loja->slug }}</small></td>
                                <td role="cell"><span class="admin-rotulo" aria-hidden="true">Responsável</span>{{ $loja->responsavel?->name ?? '—' }}<small>{{ $loja->responsavel?->email }}</small></td>
                                <td role="cell"><span class="admin-rotulo" aria-hidden="true">Situação da loja</span><span @class(['situacao', 'ativa' => $loja->ativo && $loja->publicado])>{{ !$loja->ativo ? 'Suspensa' : ($loja->publicado ? 'Publicada' : 'Em configuração') }}</span></td>
                                <td role="cell">
                                    <span class="admin-rotulo" aria-hidden="true">Assinatura</span>
                                    @include('dashcortes.admin.vigencia')
                                </td>
                                <td role="cell"><a class="botao secundario" href="{{ route('dashcortes.admin.lojas.show', $loja) }}" aria-label="Ver detalhes de {{ $loja->nome }}">Ver loja <span aria-hidden="true">↗</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('dashcortes.painel.paginacao', ['pagina' => $lojas])
    </section>
@endsection
