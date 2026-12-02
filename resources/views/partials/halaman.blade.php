@if ($paginator->hasPages())
<nav class="halaman" aria-label="Halaman">
  @if ($paginator->onFirstPage())<span class="tombol garis kecil-t" style="opacity:.4">&larr; Sebelumnya</span>
  @else<a class="tombol garis kecil-t" href="{{ $paginator->previousPageUrl() }}">&larr; Sebelumnya</a>@endif
  <span class="info-h">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} &middot; {{ number_format($paginator->total(), 0, ',', '.') }} data</span>
  @if ($paginator->hasMorePages())<a class="tombol garis kecil-t" href="{{ $paginator->nextPageUrl() }}">Berikutnya &rarr;</a>
  @else<span class="tombol garis kecil-t" style="opacity:.4">Berikutnya &rarr;</span>@endif
</nav>
@endif
