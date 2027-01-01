@extends('layouts.app')
@section('title', 'Jurnal')
@php($doc = App\Support\Modules::documents()['jurnal-umum'])
@section('main')
<x-ui.head :title="$doc->title" :sub="$doc->about">
    <a href="{{ route('reports.export', ['buku-besar', 'bulan' => $month]) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh</a>
    @can($doc->ability('create'))<a href="{{ route('documents.create', $doc->type) }}" class="tombol-utama"><x-ui.icon name="plus" />{{ $doc->config['create'] }}</a>@endcan
</x-ui.head>
<x-ui.tabs label="Saring sumber" :items="array_map(fn ($name, $n) => [$name.' '.angka($n), route('journals', array_filter(['tab' => $name === 'Semua' ? null : $name, 'q' => request('q'), 'bulan' => request('bulan')])), ($tab ?? 'Semua') === $name], array_keys($counts), $counts)" />
<form class="flex flex-wrap items-center gap-2" data-auto-submit>
    @if ($tab)<input type="hidden" name="tab" value="{{ $tab }}">@endif
    <x-ui.search :placeholder="$doc->config['search']" />
    <x-ui.select label="Cabang" :options="[session('branch_id') => 'Cabang '.session('branch')]" />
    <x-ui.select label="Bulan" name="bulan" :options="$months + ['semua' => 'Semua bulan']" :value="$month" />
</form>
<div class="kartu p-2">@if ($rows->isEmpty())<x-ui.empty title="Tidak ada yang cocok">Coba kata kunci, sumber, atau bulan lain.</x-ui.empty>@else<x-ui.sheet :table="$table" />@endif</div>
{{ $rows->links('components.ui.pages') }}
@endsection
