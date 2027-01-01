@props(['tile'])
@php($length = 2 * M_PI * 36)
<x-bento.tile :size="$tile['size']" :href="$tile['href']" class="justify-center">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0"><p class="font-semibold text-abu-600">{{ $tile['title'] }}</p><p class="mt-1.5 text-xs/[18px] text-abu-600">{{ $tile['note'] }}</p></div>
        <svg viewBox="0 0 84 84" class="size-[84px] shrink-0" role="img" aria-label="{{ $tile['percent'] }}%">
            <circle cx="42" cy="42" r="36" fill="none" stroke="var(--color-abu-100)" stroke-width="10" />
            <circle cx="42" cy="42" r="36" fill="none" stroke="var(--color-brand-400)" stroke-width="10" stroke-dasharray="{{ round($length * min(100, $tile['percent']) / 100, 1) }} {{ round($length, 1) }}" transform="rotate(-90 42 42)" />
            <text x="42" y="47" text-anchor="middle" font-size="15" font-weight="600" fill="var(--color-abu-900)">{{ $tile['percent'] }}%</text>
        </svg>
    </div>
</x-bento.tile>
