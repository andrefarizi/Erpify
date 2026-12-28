@extends('layouts.app')
@section('title', $doc->title)
@php
    // Dua isian pertama selain isian utama ikut tampil di daftar dokumen umum.
    $extra = $doc->isRecord ? array_slice(array_filter($doc->fields, fn ($f, $name) => $f->kind !== 'area' && $name !== $doc->config['party'], ARRAY_FILTER_USE_BOTH), 0, 2) : [];
@endphp
@section('main')
<x-ui.head :title="$doc->title" :sub="$doc->about">
    @can($doc->ability('create'))<a href="{{ route('documents.create', $doc->type) }}" class="tombol-utama"><x-ui.icon name="plus" />Buat {{ $doc->one }}</a>@endcan
</x-ui.head>
<x-document.tabs :doc="$doc" :counts="$counts" />
<form class="flex max-w-sm gap-2">
    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input type="search" name="q" value="{{ request('q') }}" class="isian" placeholder="Cari nomor atau {{ lcfirst($doc->partyLabel) }}" aria-label="Cari">
    <button class="tombol-putih"><x-ui.icon name="search" />Cari</button>
</form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())
        <x-ui.empty :title="request()->hasAny(['q', 'status']) ? 'Tidak ada yang cocok' : 'Belum ada '.$doc->one">{{ request()->hasAny(['q', 'status']) ? 'Coba kata kunci atau status lain.' : 'Dokumen yang Anda buat akan muncul di sini.' }}</x-ui.empty>
    @else
        <table class="tabel">
            <thead><tr><th>Nomor</th><th>{{ $doc->partyLabel }}</th>@foreach ($extra as $f)<th @class(['angka' => $f->isNumber()])>{{ $f->label }}</th>@endforeach<th>Tanggal</th>@if ($doc->totalLabel)<th class="angka">Nilai</th>@endif<th>Status</th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    @php($data = $extra ? json_decode($r->data, true) : [])
                    <tr class="hover:bg-abu-50">
                        <td><a href="{{ route('documents.show', [$doc->type, $r->id]) }}" class="hover:text-brand-600"><x-document.number :color="$doc->color" :value="$r->number" /></a></td>
                        <td class="font-semibold">{{ $r->party }}</td>
                        @foreach ($extra as $name => $f)<td @class(['angka' => $f->isNumber()])>{{ $f->show($data[$name] ?? null) }}</td>@endforeach
                        <td class="whitespace-nowrap">{{ tanggal($r->doc_date) }}</td>
                        @if ($doc->totalLabel)<td class="angka">{{ $r->total === null ? '-' : rupiah($r->total) }}</td>@endif
                        <td><x-ui.stamp :status="$r->status" :label="$doc->labels[$r->status]" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
