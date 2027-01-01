@extends('layouts.app')
@section('title', $master->title)
@section('main')
<x-ui.head :title="$master->title" :sub="$master->about">
    @can($master->ability('manage'))
        <a href="{{ route('masters.import', $master->type) }}" class="tombol-putih"><x-ui.icon name="upload" />Impor dari Excel</a>
        <a href="{{ route('masters.create', $master->type) }}" class="tombol-utama"><x-ui.icon name="plus" />Tambah {{ $master->one }}</a>
    @endcan
</x-ui.head>
<x-ui.tabs label="Saring" :items="array_map(fn ($name, $n) => [$name.' '.angka($n), route('masters.index', array_filter([$master->type, 'tab' => $name === 'Semua' ? null : $name, 'q' => request('q')])), $tab === $name || ($name === 'Semua' && ! isset($master->config['tabs'][$tab]))], array_keys($counts), $counts)" />
<form class="flex">@if ($tab)<input type="hidden" name="tab" value="{{ $tab }}">@endif<x-ui.search :placeholder="$master->config['search']" /></form>
<div class="kartu p-2">
    @if ($rows->isEmpty())
        <x-ui.empty :title="request()->hasAny(['q', 'tab']) ? 'Tidak ada yang cocok' : 'Belum ada '.$master->one">{{ request()->hasAny(['q', 'tab']) ? 'Coba kata kunci lain.' : 'Data yang Anda tambahkan akan muncul di sini.' }}</x-ui.empty>
    @else
        <x-ui.table :tall="! (App\Support\Modules::all()[$master->module]['compact'] ?? false)" :columns="$master->list" :rows="$rows" :href="fn ($r) => route('masters.show', [$master->type, $r['id']])" />
    @endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
