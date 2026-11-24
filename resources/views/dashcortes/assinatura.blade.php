@extends('dashcortes.empresa-layout')
@section('title', 'Assinatura')
@section('contexto')
    <p class="eyebrow"><span></span> {{ $loja->nome }}</p>
    <h2>{{ $loja->temAcessoAoPainel() ? 'Gerencie sua assinatura' : 'Ative seu painel' }}</h2>
    <p>Com a assinatura vigente, você pode configurar os serviços e publicar o link de agendamento.</p>
    @php($mensalidade = \App\DashCortes\Models\PrecoAssinatura::atual())
    @if($mensalidade > 0)
        <p class="empresa-preco"><strong>R$ {{ number_format($mensalidade / 100, 2, ',', '.') }}</strong> / mês</p>
    @endif
@endsection
@section('content')
    <ol class="empresa-etapas"><li>1. Cadastro</li><li aria-current="step">2. Pagamento</li></ol>
    <h1>{{ $loja->temAcessoAoPainel() ? 'Sua assinatura' : 'Pagamento da assinatura' }}</h1>
    @if($loja->temAcessoAoPainel())
        @if($assinatura->vigenteAte())<p>O período atual expira em {{ $assinatura->vigenteAte()->format('d/m/Y') }}.</p>@endif
        <p><a class="button button-gold" href="{{ route('dashcortes.painel.index', $loja) }}">Acessar painel →</a></p>
    @elseif($assinatura->status === 'cancelada')
        <p class="empresa-alert">A assinatura foi cancelada.</p>
    @elseif($ultima?->asaas_payment_id && ($ultima->fatura_url || $ultima->pix || $ultima->status !== 'pendente'))
        <p>Acompanhe a cobrança gerada para este ciclo.</p>
        <a class="button button-gold" href="{{ route('dashcortes.lojas.cobrancas.show', [$loja, $ultima]) }}">Ver cobrança →</a>
    @elseif(filled(config('dashcortes.asaas.api_key')))
        <p>Escolha Pix ou cartão para pagar pelo Asaas.</p>
        <form class="empresa-form" action="{{ route('dashcortes.painel.assinatura.pagar', $loja) }}" method="post">
            @csrf
            @include('dashcortes.pagador', ['metodo' => $ultima && in_array($ultima->status, ['pendente', 'emitindo', 'revisao']) ? $ultima->metodo : null])
        </form>
    @else
        <p class="empresa-alert">A emissão de cobranças está indisponível no momento. Você pode voltar a esta tela depois de entrar na sua conta.</p>
    @endif
    @foreach($cobrancas as $cobranca)
        <p><a href="{{ route('dashcortes.lojas.cobrancas.show', [$loja, $cobranca]) }}">Cobrança de {{ $cobranca->vencimento_em->format('d/m/Y') }} · {{ $cobranca->status }}</a></p>
    @endforeach
    {{ $cobrancas->links() }}
    <p><a href="{{ route('dashcortes.painel.chamados', $loja) }}">Falar com o suporte</a></p>
@endsection
