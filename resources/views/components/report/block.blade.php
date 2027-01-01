{{-- Satu blok laporan, bentuknya dijelaskan di App\Reports\Report. $inside menaruh judul di dalam kartu. --}}
@props(['block', 'inside' => false])
@if ($block instanceof App\Support\Table)
    @if ($inside)
        <section class="kartu px-5 pt-[26px] pb-5"><h2>{{ $block->title }}</h2><div class="mt-3"><x-ui.sheet :table="$block" /></div></section>
    @else
        <section>
            @if ($block->title)<h2 class="mb-3">{{ $block->title }}</h2>@endif
            {{-- Kolom tanpa judul berarti tabelnya cukup dibaca tanpa baris kepala. --}}
            <div class="kartu p-2">@if (count($block->rows) > 1)<x-ui.sheet :table="$block" :header="! isset($block->columns['']) || count($block->columns) > 2" />@else<x-ui.empty title="Belum ada data">Coba bulan atau cabang lain.</x-ui.empty>@endif</div>
        </section>
    @endif
@elseif (isset($block['grid']))
    <div class="grid items-start gap-[40px] lg:grid-cols-(--kolom)" style="--kolom: {{ $block['sizes'] ?? '1fr 1fr' }}">
        @foreach ($block['grid'] as $column)<div class="min-w-0 space-y-6">@foreach ($column as $item)<x-report.block :block="$item" :inside="$block['inside'] ?? false" />@endforeach</div>@endforeach
    </div>
@elseif (isset($block['alert']))
    <x-ui.alert :tone="$block['alert'][0]" :title="$block['alert'][1]">{{ $block['alert'][2] }}</x-ui.alert>
@elseif (isset($block['ranks']))
    @php($top = max(1, ...array_values($block['rows'] ?: [1])))
    <section class="kartu px-5 pt-[26px] pb-5"><h2>{{ $block['ranks'] }}</h2>
        <dl class="mt-4">@foreach ($block['rows'] as $label => $value)<div class="flex h-8 items-center"><dt class="w-[202px] shrink-0 truncate pr-3 text-abu-600">{{ $label }}</dt><dd class="flex flex-1 items-center gap-3"><span class="h-3.5 min-w-1 rounded-r-[4px] bg-brand-400" style="width: {{ round($value / $top * 84, 1) }}%"></span><span class="font-semibold">{{ angka($value) }}</span></dd></div>@endforeach</dl>
    </section>
@elseif (isset($block['sum']))
    <div class="flex items-center justify-between border-t border-abu-300 pt-2"><span class="font-semibold">{{ $block['sum'] }}</span><span class="text-lg/7 font-bold">{{ rupiah($block['value']) }}</span></div>
@elseif (isset($block['summary']))
    <dl class="ml-auto w-full max-w-[480px]">
        @foreach ($block['summary'] as [$label, $value])
            <div @class(['flex items-center justify-between', 'h-[30px]' => ! $loop->last, 'mt-1.5 border-t border-abu-300 pt-2 font-semibold' => $loop->last])><dt class="{{ $loop->last ? '' : 'text-abu-600' }}">{{ $label }}</dt><dd class="{{ $loop->last ? 'text-lg/7 font-bold' : '' }}">{{ rupiah($value) }}</dd></div>
        @endforeach
    </dl>
@elseif (isset($block['link']))
    <p class="tak-cetak"><a href="{{ $block['href'] }}" class="font-semibold text-brand-600 hover:underline">{{ $block['link'] }}</a></p>
@elseif (isset($block['engine']))
    @include('pages.reports.engine-off')
@endif
