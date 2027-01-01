{{-- Grafik batang. $series: nama => daftar nilai, sejajar dengan $labels. $mark: nomor batang yang diberi angka, true untuk yang terakhir. --}}
@props(['title', 'labels', 'series', 'mark' => false, 'max' => 4])
@php
    $peak = max(1, ...array_merge(...array_values($series)));
    // Skala dibulatkan ke angka yang enak dibaca, paling banyak $max garis.
    $unit = 10 ** floor(log10($peak / $max));
    $step = $unit * collect([1, 2, 2.5, 5, 10])->first(fn ($n) => $n * $unit * $max >= $peak);
    $lines = (int) ceil($peak / $step);
    $top = $lines * $step;
    $colors = ['bg-brand-400', 'bg-kuning-500'];
@endphp
<div {{ $attributes->class(['relative min-h-[190px] flex-1 pb-6 pl-14']) }} role="img" aria-label="{{ $title }}: {{ implode('; ', array_map(fn ($name, $values) => (count($series) > 1 ? "$name " : '').implode(', ', array_map(fn ($l, $v) => "$l ".angka($v), $labels, $values)), array_keys($series), $series)) }}">
    <div class="relative h-full">
        @for ($i = 0; $i <= $lines; $i++)
            <span class="absolute inset-x-0 h-px {{ $i ? 'bg-abu-100' : 'bg-abu-300' }}" style="bottom: {{ $i / $lines * 100 }}%"></span>
            <span class="absolute -left-14 w-11 translate-y-1/2 text-right text-[11px]/4 text-abu-600" style="bottom: {{ $i / $lines * 100 }}%">{{ angka($i * $step) }}</span>
        @endfor
        <div class="absolute inset-0 flex">
            @foreach ($labels as $i => $label)
                <div class="group relative flex min-w-0 flex-1 items-end justify-center gap-0.5" title="{{ $label }}: {{ implode(', ', array_map(fn ($name, $v) => (count($series) > 1 ? "$name " : '').angka($v[$i]), array_keys($series), $series)) }}">
                    @foreach (array_values($series) as $n => $values)
                        <span class="relative w-6 rounded-t-[4px] {{ $colors[$n] }} group-hover:opacity-80" style="height: {{ round($values[$i] / $top * 100, 2) }}%">@if ($mark !== false && ($mark === $i || ($mark === true && $loop->parent->last)))<span class="absolute -top-5 left-1/2 -translate-x-1/2 text-[11px]/4 font-semibold whitespace-nowrap">{{ angka($values[$i]) }}</span>@endif</span>
                    @endforeach
                    <span class="absolute top-full mt-2 text-[11px]/4 whitespace-nowrap text-abu-600">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
