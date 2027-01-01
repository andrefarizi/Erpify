@props(['tile'])
<x-bento.tile :size="$tile['size']">
    <h2 class="mb-3 text-[15px]/5 tracking-normal">{{ $tile['title'] }}</h2>
    @forelse ($tile['rows'] as [$label, $text, $percent, $url])
        @php($bad = str_starts_with($text, '!'))
        <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="mb-3.5 block shrink-0 {{ $url ? 'hover:text-brand-600' : '' }}">
            <span class="flex justify-between gap-3"><span class="truncate">{{ $label }}</span><span class="font-semibold whitespace-nowrap {{ $bad ? 'text-merah-700' : '' }}">{{ ltrim($text, '!') }}</span></span>
            <span class="mt-1.5 block h-1.5 rounded-full bg-abu-100"><span class="block h-full rounded-full {{ $bad ? 'bg-merah-700' : 'bg-brand-400' }}" style="width: {{ max(2, min(100, round($percent))) }}%"></span></span>
        </{{ $url ? 'a' : 'div' }}>
    @empty
        <p class="text-abu-600">Semua aman.</p>
    @endforelse
</x-bento.tile>
