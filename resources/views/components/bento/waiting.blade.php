{{-- Kotak biru: dokumen yang menunggu keputusan pengguna --}}
@props(['waiting', 'size' => '2x2', 'limit' => 4])
<x-bento.tile :size="$size" brand>
    <h2 class="text-[15px]">Menunggu tindakan Anda</h2>
    <p class="my-2 text-5xl font-bold tracking-tight">{{ $waiting->count() }}</p>
    @forelse ($waiting->take($limit) as $d)
        @php($doc = App\Support\Modules::documents()[$d->type])
        <a href="{{ route('documents.show', [$d->type, $d->id]) }}" class="flex items-center gap-3 border-t border-brand-700 py-2.5 hover:underline">
            <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $doc->flow === 'posting' ? 'Periksa dan posting' : 'Putuskan' }} {{ $doc->one }}</span><span class="block truncate text-xs text-brand-100">{{ $d->party }}, {{ $d->number ?? 'draf' }}</span></span>
            @if ($d->total !== null)<span class="hidden font-semibold sm:block">{{ rupiah($d->total) }}</span>@endif
            <x-ui.icon name="chevron-right" />
        </a>
    @empty
        <p class="mt-auto text-brand-100">Semua sudah diputuskan. Dokumen baru yang butuh keputusan Anda akan muncul di sini.</p>
    @endforelse
    @if ($waiting->count() > $limit)<a href="{{ route('approvals') }}" class="mt-auto border-t border-brand-700 pt-3 font-semibold hover:underline">Lihat semua</a>@endif
</x-bento.tile>
