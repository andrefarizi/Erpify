@props(['tile'])
@php($top = max(1, ...array_values($tile['rows'])))
<x-bento.tile :size="$tile['size']">
    <h2 class="mb-2.5 text-[15px]/5 tracking-normal">{{ $tile['title'] }}</h2>
    <dl>
        @forelse ($tile['rows'] as $label => $value)
            <div class="flex h-8 items-center gap-3"><dt class="w-[170px] shrink-0 truncate text-abu-600">{{ $label }}</dt><dd class="flex flex-1 items-center gap-3"><span class="h-3.5 min-w-1 rounded-r-[4px] bg-brand-400" style="width: {{ round($value / $top * 62, 1) }}%"></span><span class="font-semibold whitespace-nowrap">{{ $tile['texts'][$label] }}</span></dd></div>
        @empty
            <p class="text-abu-600">Belum ada data.</p>
        @endforelse
    </dl>
</x-bento.tile>
