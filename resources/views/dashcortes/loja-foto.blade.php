<button class="gallery-photo {{ $destaque ? 'gallery-photo-featured' : '' }}" type="button"
    data-photo data-category="{{ $foto['categoria'] }}" data-src="{{ $foto['url'] }}" data-caption="{{ $foto['legenda'] }}"
    aria-label="Ampliar {{ $foto['legenda'] ?: 'foto '.$numero }}">
    <span class="gallery-frame">
        <img src="{{ $foto['url'] }}" alt="{{ $foto['legenda'] ?: ($foto['categoria'] === 'barbearia' ? 'Interior da barbearia '.$loja->nome : 'Trabalho da barbearia '.$loja->nome) }}" loading="lazy" decoding="async">
        <span class="gallery-open" aria-hidden="true">↗</span>
    </span>
    @if($foto['legenda'])<span class="gallery-caption">{{ $foto['legenda'] }}</span>@endif
</button>
