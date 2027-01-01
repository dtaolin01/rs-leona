@if ($paginator->hasPages())
<nav class="pages" aria-label="Halaman">
  @if (! $paginator->onFirstPage())<a class="btn line sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Sebelumnya') }}</a>@endif
  <span class="muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
  @if ($paginator->hasMorePages())<a class="btn line sm" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Berikutnya') }}</a>@endif
</nav>
@endif
