@extends('dashcortes.loja-layout')
@section('title', 'Minhas reservas · '.$loja->nome)
@section('content')
    <section class="subpage">
        <a class="text-button" href="{{ route('dashcortes.lojas.show', $loja) }}">← Voltar ao agendamento</a>
        <h1>Minhas reservas</h1>
        <div class="receipt-list">
            @forelse($reservas as $reserva)
                <a class="card receipt-entry" href="{{ route('dashcortes.lojas.agendamentos.show', [$loja, $reserva]) }}">
                    <span class="pill {{ $reserva->status }}">{{ ucfirst(str_replace('_', ' ', $reserva->status)) }}</span>
                    <strong>{{ $reserva->inicio->timezone('America/Sao_Paulo')->format('d/m/Y · H:i') }}</strong>
                    <span class="muted">{{ $reserva->profissional->nome }} · {{ implode(', ', array_column($reserva->itens, 'nome')) }}</span>
                </a>
            @empty
                <p class="notice">Você ainda não tem reservas em {{ $loja->nome }}.</p>
            @endforelse
        </div>
        {{ $reservas->links() }}
    </section>
@endsection
