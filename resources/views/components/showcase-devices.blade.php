@props(['image' => null, 'mobileImage' => null, 'label', 'category', 'link' => null, 'note' => 'PRÉVIA DO PROJETO'])
@php
    $hasImage = filled($image) && $image !== '/computer.jpg';
    $phoneImage = $mobileImage ?: ($hasImage ? $image : null);
@endphp
<div class="service-showcase-visual">
    <div class="service-showcase-visual-heading"><span class="dash-micro">DASH / {{ $category }}</span>@if($link)<a class="dash-link" href="{{ $link }}" target="_blank" rel="noopener noreferrer">Ver demonstração <span aria-hidden="true">↗</span></a>@endif</div>
    <div class="service-showcase-stage has-mobile">
        <div class="service-showcase-desktop">
            <div class="service-showcase-browser" aria-hidden="true"><span class="service-browser-dots"><i></i><i></i><i></i></span><span>{{ $category }} / EXPERIÊNCIA DIGITAL</span><span>+</span></div>
            @if($hasImage)
                <img src="{{ $image }}" alt="Prévia de {{ $label }}" loading="lazy" decoding="async">
            @else
                <div class="service-showcase-placeholder"><x-dash-mark /><span>{{ $category }}</span></div>
            @endif
        </div>
        <div @class(['service-showcase-mobile', 'is-image-detail' => !$mobileImage])>
            <div class="service-phone-camera" aria-hidden="true"><i></i></div>
            <div class="service-phone-screen">
                @if($phoneImage)
                    <img src="{{ $phoneImage }}" alt="{{ $mobileImage ? 'Versão no celular de ' : 'Detalhe da prévia de ' }}{{ $label }}" loading="lazy" decoding="async">
                @else
                    <div class="service-phone-placeholder"><x-dash-mark /><span>{{ $category }}</span></div>
                @endif
            </div>
            <span class="service-phone-home" aria-hidden="true"></span>
        </div>
        <span class="service-showcase-device-note dash-micro">{{ $mobileImage ? 'DESKTOP + MOBILE' : $note }}</span>
    </div>
</div>
