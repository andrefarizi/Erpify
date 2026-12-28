@props(['title', 'value', 'note', 'size' => '1x1', 'href' => null, 'danger' => false])
<x-bento.tile :size="$size" :href="$href" class="justify-between">
    <p class="font-semibold text-abu-600">{{ $title }}</p>
    <div><p class="truncate text-[28px]/9 font-bold tracking-tight {{ $danger ? 'text-merah-700' : '' }}">{{ $value }}</p><p class="text-xs text-abu-600">{{ $note }}</p></div>
</x-bento.tile>
