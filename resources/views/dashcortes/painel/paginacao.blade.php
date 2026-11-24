@if($pagina->hasPages())
    <nav class="paginacao" aria-label="Paginação">
        @if($pagina->previousPageUrl()) <a class="botao secundario" href="{{ $pagina->previousPageUrl() }}">Anterior</a> @endif
        <span>Página {{ $pagina->currentPage() }} de {{ $pagina->lastPage() }}</span>
        @if($pagina->nextPageUrl()) <a class="botao secundario" href="{{ $pagina->nextPageUrl() }}">Próxima</a> @endif
    </nav>
@endif
