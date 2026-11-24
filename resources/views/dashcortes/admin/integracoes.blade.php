@extends('dashcortes.admin.layout')
@section('title', 'Integrações')
@section('content')
    <div class="pilha">
        <section class="cartao pilha">
            <h2>Asaas da plataforma</h2>
            <dl class="admin-dados">
                <div><dt>Chave da API</dt><dd>{{ $asaas_configurado ? 'Configurada' : 'Pendente' }}</dd></div>
                <div><dt>Token do webhook</dt><dd>{{ $webhook_configurado ? 'Configurado' : 'Pendente' }}</dd></div>
            </dl>
        </section>
        <section class="cartao pilha">
            <h2>Cobranças que precisam de atenção</h2>
            @forelse($cobrancas_pendentes_de_revisao as $cobranca)
                <p class="admin-evento">
                    <a class="admin-link" href="{{ route('dashcortes.admin.lojas.show', $lojas[$cobranca->loja_id]) }}">{{ $lojas[$cobranca->loja_id]->nome }}</a>
                    · Cobrança #{{ $cobranca->id }} · {{ ['revisao' => 'Em revisão', 'emitindo' => 'Em emissão', 'vencida' => 'Vencida'][$cobranca->status] }}
                </p>
            @empty
                <p class="ajuda">Nenhuma cobrança em revisão, em emissão ou vencida.</p>
            @endforelse
        </section>
        <section class="cartao pilha">
            <h2>Reservas pagas em revisão</h2>
            @forelse($reservas_pendentes_de_revisao as $reserva)
                <p class="admin-evento">
                    <a class="admin-link" href="{{ route('dashcortes.admin.lojas.show', $lojas[$reserva->loja_id]) }}">{{ $lojas[$reserva->loja_id]->nome }}</a>
                    · Agendamento #{{ $reserva->id }}
                </p>
            @empty
                <p class="ajuda">Nenhuma reserva paga em revisão.</p>
            @endforelse
        </section>
    </div>
@endsection
