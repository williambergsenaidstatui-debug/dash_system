@php
    $rotulos = ['confirmado' => 'Confirmado', 'aguardando_pagamento' => 'Aguardando pagamento', 'cancelado' => 'Cancelado', 'concluido' => 'Concluído', 'falta' => 'Falta', 'expirado' => 'Expirado'];
@endphp
@if($reservas->isEmpty())
    <p class="estado-vazio">{{ $vazio }}</p>
@else
    <ul class="lista-agenda">
        @foreach($reservas as $reserva)
            @php($inicio = $reserva->inicio->timezone('America/Sao_Paulo'))
            <li>
                <a href="{{ route('dashcortes.lojas.agendamentos.show', [$loja, $reserva]) }}">
                    <time datetime="{{ $inicio->toIso8601String() }}">{{ $inicio->format($mostrarData ? 'd/m · H:i' : 'H:i') }}</time>
                    <span><strong>{{ $reserva->cliente?->name }}</strong><small>{{ $reserva->profissional?->nome }}</small></span>
                    <span class="situacao @if($reserva->status === 'confirmado') ativa @endif">{{ $rotulos[$reserva->status] ?? $reserva->status }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
