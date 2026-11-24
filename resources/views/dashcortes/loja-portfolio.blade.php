@extends('dashcortes.loja-layout')
@section('title', 'Portfólio · '.$loja->nome)
@push('scripts')
    <script src="{{ asset('dashcortes-assets/storefront/portfolio.js') }}" defer></script>
@endpush

@section('content')
    <div class="container portfolio-page">
        <a class="text-button" href="{{ route('dashcortes.lojas.show', $loja) }}">← Voltar à loja</a>
        <section class="gallery" id="portfolio" aria-labelledby="gallery-title" data-gallery>
            <div class="gallery-heading"><h1 id="gallery-title">Portfólio</h1><div class="gallery-filters" role="group" aria-label="Filtrar fotos">
                <button type="button" aria-pressed="true" data-filter="todas">Todas</button>
                <button type="button" aria-pressed="false" data-filter="cortes">Cortes</button>
                <button type="button" aria-pressed="false" data-filter="barbearia">A barbearia</button>
            </div></div>
            @php($destaqueFoto = collect($fotosGaleria)->firstWhere('destaque', true) ?? $fotosGaleria[0])
            @php($fotosRestantes = collect($fotosGaleria)->reject(fn ($foto) => $foto['url'] === $destaqueFoto['url'])->values()->all())
            <div class="gallery-grid" data-photo-count="{{ count($fotosGaleria) }}">
                @include('dashcortes.loja-foto', ['foto' => $destaqueFoto, 'destaque' => true, 'numero' => 1])
                @foreach($fotosRestantes as $foto)
                    @include('dashcortes.loja-foto', ['foto' => $foto, 'destaque' => false, 'numero' => $loop->iteration + 1])
                @endforeach
            </div>
            <p data-gallery-empty role="status" hidden>Nenhuma foto nesta categoria.</p>
            <dialog class="gallery-lightbox" aria-label="Foto ampliada"><button type="button" class="lightbox-close" aria-label="Fechar foto">×</button><img alt=""><p></p></dialog>
        </section>
    </div>
@endsection
