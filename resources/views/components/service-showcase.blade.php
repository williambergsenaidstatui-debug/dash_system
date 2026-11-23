@props(['service', 'index'])
@php
    $contactUrl = 'https://wa.me/5515998198163?text='.rawurlencode('Olá! Quero saber mais sobre '.$service->name.' para '.$service->niche.'.');
    $palette = $service->showcasePalette();
@endphp
<article @class(['service-showcase-row', 'is-reversed' => $index % 2 === 1]) id="service-{{ $service->id }}" aria-labelledby="service-title-{{ $service->id }}" data-service-showcase style="--service-accent: {{ $palette['accent'] }}; --service-rgb: {{ $palette['rgb'] }}; --service-text: {{ $palette['text'] }}; --service-on-accent: {{ $palette['on_accent'] }};">
    <div class="service-showcase-copy">
        <p class="service-showcase-badge"><i aria-hidden="true"></i>{{ $service->niche }}</p>
        <span class="service-showcase-brand dash-micro">DASH / SOLUÇÕES DIGITAIS</span>
        <h3 id="service-title-{{ $service->id }}">{{ $service->name }}</h3>
        <p class="service-showcase-description">{{ Str::limit($service->description, 450) }}</p>
        @if(mb_strlen($service->description) > 450)
            <details class="service-showcase-full"><summary role="button">Ler descrição completa <span aria-hidden="true">+</span></summary><p>{{ $service->description }}</p></details>
        @endif
        <x-showcase-features :items="$service->features ?? []" :label="'Destaques de '.$service->name" />
        <div class="service-showcase-actions"><a class="dash-button" href="{{ $contactUrl }}">Quero este serviço</a><a class="dash-link" href="#configurador">Personalizar minha solução</a></div>
    </div>
    <x-showcase-devices :image="$service->image_path" :mobile-image="$service->mobile_image_path" :label="$service->name" :category="$service->niche" :link="$service->link" note="PRÉVIA DO SERVIÇO" />
</article>
