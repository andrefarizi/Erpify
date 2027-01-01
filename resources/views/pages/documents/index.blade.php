@extends('layouts.app')
@section('title', $doc->title)
@php($filtered = request()->hasAny(['q', 'tab', 'bulan']))
@section('main')
<x-ui.head :title="$doc->title" :sub="$doc->about">
    <a href="{{ route('documents.export', [$doc->type] + request()->query()) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh</a>
    @can($doc->ability('create'))<a href="{{ route('documents.create', $doc->type) }}" class="tombol-utama"><x-ui.icon name="plus" />{{ $doc->config['create'] }}</a>@endcan
</x-ui.head>
<x-ui.tabs label="Saring status" :items="array_map(fn ($name, $n) => [$name.' '.angka($n), route('documents.index', array_filter([$doc->type, 'tab' => $name === 'Semua' ? null : $name, 'q' => request('q'), 'bulan' => request('bulan')])), $tab === $name || ($name === 'Semua' && ! isset($doc->tabs[$tab]))], array_keys($counts), $counts)" />
@if ($rows->isEmpty() && ! $filtered)
    <x-ui.empty :title="'Belum ada '.$doc->one">
        {{ $doc->config['empty'] ?? ucfirst($doc->one).' yang Anda buat akan muncul di sini.' }}
        <x-slot:action>@can($doc->ability('create'))<a href="{{ route('documents.create', $doc->type) }}" class="tombol-putih">{{ $doc->config['create'] }}</a>@endcan</x-slot:action>
    </x-ui.empty>
@else
    <form class="flex flex-wrap items-center gap-2" data-auto-submit>
        @if ($tab)<input type="hidden" name="tab" value="{{ $tab }}">@endif
        <x-ui.search :placeholder="$doc->config['search']" />
        <x-ui.select label="Cabang" :options="[session('branch_id') => 'Cabang '.session('branch')]" />
        <x-ui.select label="Bulan" name="bulan" :options="$months + ['semua' => 'Semua bulan']" :value="$month" />
    </form>
    <div class="kartu p-2">
        @if ($rows->isEmpty())
            <x-ui.empty title="Tidak ada yang cocok">Coba kata kunci, status, atau bulan lain.</x-ui.empty>
        @else
            <x-ui.table tall :columns="$doc->list" :rows="$rows" :color="$doc->color" :href="fn ($r) => route('documents.show', [$doc->type, $r['id']])" />
        @endif
    </div>
    {{ $rows->links('components.ui.pages') }}
@endif
@endsection
