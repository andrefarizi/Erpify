@props(['color' => 'bg-abu-300', 'value' => null])
<span class="inline-flex items-center gap-2 font-semibold whitespace-nowrap"><span class="size-2 shrink-0 rounded-full {{ $color }}"></span>{{ $value ?? 'Draf, belum bernomor' }}</span>
