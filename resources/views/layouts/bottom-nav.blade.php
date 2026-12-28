@php($tabs = array_filter([['Beranda', 'home', route('home'), '/', true], ['Persetujuan', 'inbox', route('approvals'), 'persetujuan', true], ['Stok', 'package', route('stock'), 'stok*', Gate::allows('stock.view')], ['Modul', 'layout-grid', route('modules'), 'modul*', true]], fn ($t) => $t[4]))
<nav class="tak-cetak fixed inset-x-0 bottom-0 z-10 flex border-t border-abu-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu bawah">
    @foreach ($tabs as [$text, $icon, $url, $match])
        <a href="{{ $url }}" @if (request()->is($match)) aria-current="page" @endif class="flex h-16 flex-1 flex-col items-center justify-center gap-1 text-[11px]/4 font-semibold text-abu-600 aria-[current=page]:text-brand-600"><x-ui.icon :name="$icon" class="size-6" />{{ $text }}</a>
    @endforeach
</nav>
