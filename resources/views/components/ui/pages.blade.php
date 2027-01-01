@if ($paginator->total())
<nav class="flex h-10 items-center gap-1 pt-1.5" aria-label="Halaman">
    <span class="flex-1 text-xs/[18px] text-abu-600">Menampilkan {{ $paginator->firstItem() ?? 0 }} sampai {{ $paginator->lastItem() ?? 0 }} dari {{ angka($paginator->total()) }}</span>
    @php($arrow = 'grid size-10 place-items-center rounded-[10px] text-abu-600')
    @if ($paginator->onFirstPage())<span class="{{ $arrow }}"><x-ui.icon name="chevron-left" /></span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $arrow }} hover:bg-abu-100"><x-ui.icon name="chevron-left" /></a>@endif
    @php($from = max(1, min($paginator->currentPage() - 1, $paginator->lastPage() - 3)))
    @foreach (range($from, min($paginator->lastPage(), $from + 3)) as $n)
        <a href="{{ $paginator->url($n) }}" @if ($n === $paginator->currentPage()) aria-current="page" @endif class="grid size-9 place-items-center rounded-[10px] {{ $n === $paginator->currentPage() ? 'bg-brand-50 font-semibold text-brand-600' : 'text-abu-600 hover:bg-abu-100' }}">{{ $n }}</a>
    @endforeach
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $arrow }} hover:bg-abu-100"><x-ui.icon name="chevron-right" /></a>@else<span class="{{ $arrow }}"><x-ui.icon name="chevron-right" /></span>@endif
</nav>
@endif
