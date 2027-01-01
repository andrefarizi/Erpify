@props(['tile'])
<x-bento.tile :size="$tile['size']">
    <h2 class="mb-1.5 text-[15px]/5 tracking-normal">{{ $tile['title'] }}</h2>
    @forelse ($tile['rows'] as [$title, $note, $right, $url])
        <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif class="flex h-[55px] shrink-0 items-center gap-3 border-b border-abu-200 last:border-0 {{ $url ? 'hover:text-brand-600' : '' }}">
            <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $title }}</span><span class="block truncate text-xs/[18px] text-abu-600">{{ $note }}</span></span>
            @if (str_starts_with($right, '#'))<x-ui.stamp :label="substr($right, 1)" />@else<span class="font-semibold whitespace-nowrap {{ str_starts_with($right, '!') ? 'text-merah-700' : '' }}">{{ ltrim($right, '!') }}</span>@endif
        </{{ $url ? 'a' : 'div' }}>
    @empty
        <p class="mt-2 text-abu-600">Belum ada yang perlu ditampilkan.</p>
    @endforelse
</x-bento.tile>
