{{-- Kotak biru: angka terpenting di modul ini --}}
@props(['tile'])
<x-bento.tile :size="$tile['size']" brand>
    <h2 class="text-[15px]/5 tracking-normal">{{ $tile['title'] }}</h2>
    <p class="mt-1 truncate text-[42px]/[50px] font-bold tracking-tight">{{ $tile['value'] }}</p>
    <p class="mt-1 text-xs/[18px] text-brand-100">{{ $tile['note'] }}</p>
    <div class="mt-auto pt-4">
        @foreach ($tile['rows'] as [$title, $note, $right, $url])
            <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="flex h-[55px] items-center gap-3 border-t border-white/90 {{ $url ? 'hover:underline' : '' }}">
                <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $title }}</span><span class="block truncate text-xs/[18px] text-brand-100">{{ $note }}</span></span>
                @if ($right !== null)<span class="font-semibold whitespace-nowrap">{{ $right }}</span>@endif
            </{{ $url ? 'a' : 'div' }}>
        @endforeach
        @if (! $tile['rows'])<p class="border-t border-white/90 pt-4 text-brand-100">Semua beres. Belum ada yang perlu diperiksa.</p>@endif
    </div>
</x-bento.tile>
