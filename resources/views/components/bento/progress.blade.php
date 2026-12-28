@props(['label', 'text', 'percent', 'danger' => false, 'href' => null])
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif class="block py-2">
    <span class="flex justify-between gap-3"><span class="truncate">{{ $label }}</span><span class="font-semibold whitespace-nowrap {{ $danger ? 'text-merah-700' : '' }}">{{ $text }}</span></span>
    <span class="mt-1.5 block h-1.5 rounded-full bg-abu-100"><span class="block h-full rounded-full {{ $danger ? 'bg-merah-700' : 'bg-brand-500' }}" style="width: {{ max(2, min(100, $percent)) }}%"></span></span>
</{{ $href ? 'a' : 'div' }}>
