@if($paginator->hasPages())
<nav class="pagination" aria-label="Páginas de {{ $anchor }}">
    @if($paginator->previousPageUrl())<a href="{{ $paginator->previousPageUrl() }}#{{ $anchor }}">Anterior</a>@endif
    <span>Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
    @if($paginator->nextPageUrl())<a href="{{ $paginator->nextPageUrl() }}#{{ $anchor }}">Próxima</a>@endif
</nav>
@endif
