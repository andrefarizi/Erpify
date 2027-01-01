@extends('layouts.app')
@section('title', $row->name)
@php($manage = Gate::allows($master->ability('manage')))
@section('main')
<x-ui.head :title="$row->name" :back="route('masters.index', $master->type)" :back-label="$master->title" :sub="$values['ringkas'] ?? $values['ket'] ?? $values[$master->code] ?? ''">
    <x-slot:badge><x-ui.stamp :status="$values['state']" :label="$values['status']" /></x-slot:badge>
    @if ($manage)
        @if (property_exists($row, 'is_active'))
            @if ($row->is_active)<button type="button" data-dialog="nonaktif" class="tombol-putih">Nonaktifkan</button>@else<form method="post" action="{{ route('masters.toggle', [$master->type, $row->id]) }}">@csrf<button class="tombol-putih">Aktifkan</button></form>@endif
        @endif
        <a href="{{ route('masters.edit', [$master->type, $row->id]) }}" class="tombol-utama"><x-ui.icon name="pencil" />Ubah</a>
    @endif
</x-ui.head>
<x-ui.tabs :items="array_map(fn ($t) => [$t, route('masters.show', array_filter([$master->type, $row->id, 'tab' => $t === 'Ringkasan' ? null : $t])), $t === $tab], $tabs)" />
@if ($tab === 'Riwayat perubahan')
    <x-ui.changes :rows="$changes" />
@elseif ($tab === 'Ringkasan')
    @if ($stats = $profile->stats())
        <div class="grid gap-4 sm:grid-cols-2 {{ count($stats) === 3 ? 'xl:grid-cols-3' : 'xl:grid-cols-4' }}">
            @foreach ($stats as [$title, $big, $note])<div class="kartu px-5 py-[18px]"><p class="text-xs/[18px] text-abu-600">{{ $title }}</p><p class="mt-1 truncate text-2xl/8 font-bold tracking-tight">{{ $big }}</p><p class="mt-1 truncate text-xs/[18px] text-abu-600">{{ $note }}</p></div>@endforeach
        </div>
    @endif
    <section class="kartu p-5">
        <h2 class="flex h-9 items-center">Data utama</h2>
        <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-4 pb-1">
            @foreach ($master->config['detail'] as $label => $key)<div class="w-[200px]"><dt class="text-xs/[18px] text-abu-600">{{ $label }}</dt><dd class="mt-0.5 font-semibold wrap-break-word">{{ isset($master->known[$key]) ? $master->known[$key]->show($values[$key] ?? null, true) : ($values[$key] ?? '-') }}</dd></div>@endforeach
        </dl>
    </section>
    @if ($related = $master->config['related'] ?? null)
        <section class="kartu p-5">
            <div class="flex h-9 items-center justify-between"><h2>{{ $related['title'] }}</h2>@if ($related['url'] ?? null)<a href="{{ url($related['url']) }}?q={{ urlencode($row->name) }}" class="px-4 font-semibold text-brand-600">Lihat semua</a>@endif</div>
            <div class="mt-3"><x-master.related :related="$related" :rows="$profile->related()" /></div>
        </section>
    @endif
@else
    <x-master.tab :master="$master" :row="$row" :values="$values" :tab="$tab" />
@endif
@if ($manage && ($row->is_active ?? false))
    <x-ui.dialog id="nonaktif" :title="'Nonaktifkan '.$master->one.' ini?'" :action="route('masters.toggle', [$master->type, $row->id])" button="Nonaktifkan" :open="$errors->has('alasan')">
        Data lama tetap tersimpan, tetapi {{ $master->one }} ini tidak bisa dipilih lagi di dokumen baru.
        <x-slot:fields><x-ui.field label="Alasan" name="alasan" placeholder="Contoh: sudah tidak dipakai" maxlength="500" required /></x-slot:fields>
    </x-ui.dialog>
@endif
@endsection
