@props(['size' => '1x1', 'title' => null, 'note' => null, 'href' => null, 'brand' => false])
@php($span = ['1x1' => '', '2x1' => 'col-span-2', '1x2' => 'xl:row-span-2', '2x2' => 'col-span-2 xl:row-span-2'][$size])
<{{ $href ? 'a' : 'section' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['flex min-w-0 flex-col p-5', $span, $brand ? 'rounded-2xl bg-brand-600 text-white' : 'kartu', 'hover:border-brand-600' => $href]) }}>
    @if ($title)<div class="mb-3 flex items-baseline justify-between gap-3"><h2 class="text-[15px]">{{ $title }}</h2>@if ($note)<span class="text-xs {{ $brand ? 'text-brand-100' : 'text-abu-600' }}">{{ $note }}</span>@endif</div>@endif
    {{ $slot }}
</{{ $href ? 'a' : 'section' }}>
