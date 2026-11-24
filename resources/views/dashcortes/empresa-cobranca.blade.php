@extends('dashcortes.empresa-layout')
@section('title', 'Cobrança da assinatura')
@section('contexto')
    <p class="eyebrow"><span></span> {{ $loja->nome }}</p>
    <h2>Assinatura DashCortes</h2>
    <p class="empresa-preco"><strong>R$ {{ number_format($cobranca->valor_centavos / 100, 2, ',', '.') }}</strong></p>
@endsection
@section('content')
    <ol class="empresa-etapas"><li>1. Cadastro</li><li aria-current="step">2. Pagamento</li></ol>
    <h1>{{ $cobranca->status === 'pago' ? 'Pagamento confirmado' : 'Cobrança da assinatura' }}</h1>
    @if($loja->temAcessoAoPainel())
        <p><a class="button button-gold" href="{{ route('dashcortes.painel.index', $loja) }}">Acessar painel →</a></p>
    @else
        <p>Status: {{ str_replace('_', ' ', $cobranca->status) }}</p>
        @if(in_array($cobranca->status, ['pendente', 'processando']))
            <div class="empresa-form">
                @if(isset($cobranca->pix['encodedImage']))
                    <img class="empresa-qr" src="data:image/png;base64,{{ $cobranca->pix['encodedImage'] }}" alt="QR Code Pix" width="190" height="190">
                @endif
                @if(isset($cobranca->pix['payload']))
                    <label>Código Pix copia e cola <input readonly value="{{ $cobranca->pix['payload'] }}"></label>
                @endif
                @if($cobranca->fatura_url)
                    <a class="button button-gold" href="{{ $cobranca->fatura_url }}" target="_blank" rel="noopener noreferrer">Abrir fatura no Asaas ↗</a>
                @endif
            </div>
        @endif
        <p><a class="button button-outline" href="{{ route('dashcortes.lojas.cobrancas.show', [$loja, $cobranca]) }}">Atualizar status</a></p>
    @endif
    <a href="{{ route('dashcortes.painel.assinatura', $loja) }}">Voltar à assinatura</a>
@endsection
