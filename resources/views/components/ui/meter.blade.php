{{-- Batang kemajuan: 78%, 0 dari 24, 6/9, atau Lengkap --}}
@props(['value'])
@php
    $part = match (true) {
        (bool) preg_match('/^([\d.,]+) ?(?:dari|\/) ?([\d.,]+)$/', $value, $m) => (float) $m[1] / max(1, (float) $m[2]),
        $value === 'Lengkap' => 1,
        default => (float) $value / 100,
    };
@endphp
<span class="flex items-center gap-2"><span class="h-2 w-[90px] shrink-0 overflow-hidden rounded-full bg-abu-100"><span class="block h-2 min-w-1 rounded-full {{ $part >= 1 ? 'bg-hijau-500' : 'bg-brand-400' }}" style="width: {{ round(min(1, $part) * 100) }}%"></span></span><span class="text-xs/[18px] whitespace-nowrap text-abu-600">{{ $value }}</span></span>
