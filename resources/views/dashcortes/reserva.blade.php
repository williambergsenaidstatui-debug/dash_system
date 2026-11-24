@extends('dashcortes.loja-layout')
@section('title', 'Sua reserva · '.$loja->nome)
@section('content')
    @php
        $pagamento = match($agendamento->forma_pagamento) {
            'local' => 'Na loja, no dia do atendimento',
            'online' => match($agendamento->cobranca?->metodo) {
                'PIX' => 'Pix',
                'CREDIT_CARD' => 'Cartão de crédito',
                default => 'No app, por Pix ou cartão',
            },
            'gratuito' => 'Agendamento gratuito',
            default => $agendamento->cobranca || $agendamento->reserva_ate ? 'No app, por Pix ou cartão' : null,
        };
    @endphp
    <section class="subpage">
        <a class="text-button" href="{{ route('dashcortes.lojas.show', $loja) }}">← Voltar para a página</a>
        <div class="card">
            <h1>{{ match($agendamento->status) { 'confirmado' => 'Agendamento confirmado!', 'aguardando_pagamento' => 'Aguardando pagamento', default => 'Detalhes da reserva' } }}</h1>
            <p class="muted">{{ $loja->nome }}</p>
            <dl class="review">
                <div><dt>Data e horário</dt><dd>{{ $agendamento->inicio->timezone('America/Sao_Paulo')->format('d/m/Y · H:i') }}</dd></div>
                <div><dt>Profissional</dt><dd>{{ $agendamento->profissional->nome }}</dd></div>
                <div><dt>Serviços</dt><dd>{{ implode(', ', array_column($agendamento->itens, 'nome')) }}</dd></div>
                <div><dt>Duração</dt><dd>{{ $agendamento->duracao_minutos }} min</dd></div>
                <div><dt>Total</dt><dd>R$ {{ number_format($agendamento->valor_centavos / 100, 2, ',', '.') }}</dd></div>
                @if($pagamento)<div><dt>Pagamento</dt><dd>{{ $pagamento }}</dd></div>@endif
                <div><dt>Status</dt><dd><span class="pill {{ $agendamento->status }}">{{ ucfirst(str_replace('_', ' ', $agendamento->status)) }}</span></dd></div>
            </dl>
            <div class="stack">
                @if($agendamento->status === 'confirmado')
                    <a class="button button-gold" href="{{ route('dashcortes.lojas.agendamentos.calendario', [$loja, $agendamento]) }}">Adicionar ao calendário</a>
                @endif
                @if($agendamento->cobranca?->asaas_payment_id)
                    <a class="button button-outline" href="{{ route('dashcortes.lojas.cobrancas.show', [$loja, $agendamento->cobranca]) }}">Ver cobrança</a>
                @endif
            </div>
            @if($agendamento->user_id === auth('dashcortes')->id() && $agendamento->status === 'aguardando_pagamento' && $agendamento->reserva_ate?->isFuture() && !$agendamento->cobranca?->fatura_url)
                <p class="notice">Seu horário fica reservado até {{ $agendamento->reserva_ate->timezone('America/Sao_Paulo')->format('H:i') }}. Pague até esse horário para confirmar.</p>
                <form class="form" action="{{ route('dashcortes.lojas.agendamentos.pagar', [$loja, $agendamento]) }}" method="post">
                    @csrf
                    @include('dashcortes.pagador', ['metodo' => $agendamento->cobranca?->metodo])
                </form>
            @endif
            @php($limite = auth('dashcortes')->user()?->papel === 'empresa' ? now() : now()->addMinutes($loja->antecedencia_cancelamento))
            @if(in_array($agendamento->status, ['aguardando_pagamento', 'confirmado']) && $agendamento->inicio->gt($limite))
                <form class="form" action="{{ route('dashcortes.lojas.agendamentos.cancelar', [$loja, $agendamento]) }}" method="post">
                    @csrf @method('DELETE')
                    <button type="submit" class="button button-danger">Cancelar reserva</button>
                </form>
            @endif
        </div>
    </section>
@endsection
