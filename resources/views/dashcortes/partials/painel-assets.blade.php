@php
    $estilosPainel = $estilosPainel ?? ['painel.css'];
@endphp
@foreach($estilosPainel as $estilo)
    <link rel="stylesheet" href="{{ asset('dashcortes-assets/painel/'.$estilo) }}?v={{ filemtime(public_path('dashcortes-assets/painel/'.$estilo)) }}">
@endforeach
<script src="{{ asset('dashcortes-assets/painel/painel.js') }}?v={{ filemtime(public_path('dashcortes-assets/painel/painel.js')) }}" defer></script>
