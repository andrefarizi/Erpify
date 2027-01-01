@props(['tile'])
@php
    $series = $tile['series'];
    $legend = count($series) > 1 && ! $tile['note']; // bila ada satuan, nama serinya sudah disebut di judul
@endphp
<x-bento.tile :size="$tile['size']">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-[15px]/5 tracking-normal">{{ $tile['title'] }}</h2>
        @if ($legend)<x-ui.legend :names="array_keys($series)" />@else<span class="text-xs/[18px] text-abu-600">{{ $tile['note'] }}</span>@endif
    </div>
    <x-ui.bars class="mt-5" :title="$tile['title']" :labels="$tile['labels']" :$series :mark="$tile['mark']" />
</x-bento.tile>
