{{-- Dasar semua kotak ringkasan. Ukuran: kolom x baris. --}}
@props(['size' => '1x1', 'title' => null, 'note' => null, 'href' => null, 'brand' => false])
@php
    [$cols, $rows] = explode('x', $size);
    $span = [1 => '', 2 => 'sm:col-span-2', 3 => 'sm:col-span-2 xl:col-span-3', 4 => 'sm:col-span-2 xl:col-span-4'][$cols].' '.[1 => '', 2 => 'xl:row-span-2', 3 => 'xl:row-span-3'][$rows];
@endphp
<{{ $href ? 'a' : 'section' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['flex min-w-0 flex-col p-5', $span, $brand ? 'rounded-2xl bg-brand-600 text-white' : 'kartu', 'hover:border-brand-600' => $href && ! $brand]) }}>
    @if ($title)<div class="flex items-baseline justify-between gap-3"><h2 class="text-[15px]/5 tracking-normal">{{ $title }}</h2>@if ($note)<span class="text-xs/[18px] {{ $brand ? 'text-brand-100' : 'text-abu-600' }}">{{ $note }}</span>@endif</div>@endif
    {{ $slot }}
</{{ $href ? 'a' : 'section' }}>
