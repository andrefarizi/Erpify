@if ($paginator->hasPages())
<nav class="flex items-center gap-2" aria-label="Halaman">
    <span class="flex-1 text-xs text-abu-600">@if (method_exists($paginator, 'total'))Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }} dari {{ $paginator->total() }}@endif</span>
    @if (! $paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tombol-putih"><x-ui.icon name="chevron-left" />Sebelumnya</a>@endif
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tombol-putih">Berikutnya<x-ui.icon name="chevron-right" /></a>@endif
</nav>
@endif
