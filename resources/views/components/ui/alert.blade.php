@props(['tone' => 'info', 'title'])
@php([$box, $icon, $ink] = ['info' => ['bg-brand-50', 'info-circle', 'text-brand-600'], 'warning' => ['bg-kuning-50', 'alert-triangle', 'text-kuning-700'], 'success' => ['bg-hijau-50', 'check', 'text-hijau-700'], 'danger' => ['bg-merah-50', 'alert-triangle', 'text-merah-700']][$tone])
<div {{ $attributes->class(['flex gap-3 rounded-[10px] px-4 py-3', $box]) }} role="{{ $tone === 'danger' ? 'alert' : 'status' }}">
    <x-ui.icon :name="$icon" :class="'size-5 '.$ink" />
    <div class="min-w-0"><p class="font-semibold">{{ $title }}</p>@if (trim($slot))<div class="mt-0.5 text-xs/[18px] text-abu-600">{{ $slot }}</div>@endif</div>
</div>
