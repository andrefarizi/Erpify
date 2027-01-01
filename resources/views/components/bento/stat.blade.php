@props(['tile'])
<x-bento.tile :size="$tile['size']" :href="$tile['href']" class="justify-between">
    <p class="font-semibold text-abu-600">{{ $tile['title'] }}</p>
    <div><p class="truncate text-2xl/8 font-bold tracking-tight {{ $tile['danger'] ? 'text-merah-700' : '' }}">{{ $tile['value'] }}</p><p class="mt-0.5 truncate text-xs/[18px] text-abu-600">{{ $tile['note'] }}</p></div>
</x-bento.tile>
