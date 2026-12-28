@extends('layouts.app')
@section('title', $row->number ?? 'Draf '.$doc->one)
@section('main')
<x-document.letterhead :doc="$doc" part="top" />
<x-ui.head :title="$row->number ?? 'Draf '.$doc->one" :back="route('documents.index', $doc->type)" :back-label="$doc->title" :sub="'Dibuat '.$row->author.', '.tanggal($row->doc_date, 'j F Y')">
    <x-slot:badge><x-ui.stamp :status="$row->status" :label="$doc->labels[$row->status]" /></x-slot:badge>
    <x-document.actions :doc="$doc" :row="$row" :next="$next" />
</x-ui.head>
@if ($chain)<x-document.chain :chain="$chain" :current="$doc->type" />@endif
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 xl:grid-cols-[minmax(0,1fr)_300px]">
    <section class="kartu space-y-5 p-5">@include($doc->isRecord ? 'pages.documents.detail-record' : 'pages.documents.detail-stock')</section>
    <aside class="tak-cetak space-y-4">
        @if ($row->status === 'void')<x-ui.alert tone="danger" title="Dokumen dibatalkan">{{ $row->void_reason }}</x-ui.alert>@endif
        @if ($row->status === 'submitted' && $row->created_by === auth()->id())<x-ui.alert title="Menunggu persetujuan">Dokumen buatan sendiri diputuskan oleh orang lain.</x-ui.alert>@endif
        @if ($next)<x-ui.alert title="Langkah berikutnya">{{ $next[2] }}</x-ui.alert>@endif
        <x-document.history :doc="$doc" :history="$history" />
    </aside>
</div>
<x-document.letterhead :doc="$doc" part="bottom" />
<x-document.void :doc="$doc" :row="$row" />
@endsection
