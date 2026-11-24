@extends('dashcortes.loja-layout')
@section('title', 'Cobrança · '.$loja->nome)
@section('content')
    <section class="subpage">
        @if($cobranca->agendamento_id)
            <a class="text-button" href="{{ route('dashcortes.lojas.agendamentos.show', [$loja, $cobranca->agendamento_id]) }}">← Voltar à reserva</a>
        @else
            <a class="text-button" href="{{ route('dashcortes.painel.assinatura', $loja) }}">← Voltar à assinatura</a>
        @endif
        <div class="card">
            <h1>Cobrança</h1>
            <p>R$ {{ number_format($cobranca->valor_centavos / 100, 2, ',', '.') }} · {{ ucfirst(str_replace('_', ' ', $cobranca->status)) }}</p>
            @if(in_array($cobranca->status, ['pendente', 'processando']))
                <div class="form">
                    @if(isset($cobranca->pix['encodedImage']))
                        <img class="qr" src="data:image/png;base64,{{ $cobranca->pix['encodedImage'] }}" alt="QR Code Pix" width="190" height="190">
                        <label>Pix copia e cola <input readonly value="{{ $cobranca->pix['payload'] ?? '' }}"></label>
                        @if(isset($cobranca->pix['expirationDate'])) <p class="muted">Validade do Pix no Asaas: {{ $cobranca->pix['expirationDate'] }}</p> @endif
                    @endif
                    @if($cobranca->fatura_url)
                        <a class="button button-gold" href="{{ $cobranca->fatura_url }}" rel="noopener noreferrer">Abrir fatura no Asaas</a>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
