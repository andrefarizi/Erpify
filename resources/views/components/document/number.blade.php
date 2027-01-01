@props(['color' => 'bg-abu-300', 'value' => null])
<span class="inline-flex max-w-full items-center gap-2 font-semibold whitespace-nowrap"><span class="size-2 shrink-0 rounded-full {{ $color }}"></span><span class="truncate">{{ $value ?? 'Draf, belum bernomor' }}</span></span>
