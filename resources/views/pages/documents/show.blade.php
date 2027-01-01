@extends('layouts.app')
@section('title', $row->number ?? 'Draf '.$doc->one)
@php($link = fn ($name) => route('documents.show', array_filter([$doc->type, $row->id, 'tab' => $name === 'rincian' ? null : $name])))
@section('main')
<x-ui.head number :title="$row->number ?? 'Draf '.$doc->one" :back="route('documents.index', $doc->type)" :back-label="$doc->title" :sub="'Dibuat '.$row->author.', '.tanggal($row->doc_date, 'j F Y')">
    <x-slot:badge><x-ui.stamp :status="$row->state" :label="$values['status']" /></x-slot:badge>
    <x-document.actions :doc="$doc" :row="$row" :problem="$problem" />
</x-ui.head>
<x-document.chain :doc="$doc" :row="$row" :chain="$chain" />
<x-ui.tabs :items="[['Rincian', $link('rincian'), $tab === 'rincian'], ['Lampiran dan dokumen terkait', $link('lampiran'), $tab === 'lampiran'], ['Riwayat perubahan', $link('riwayat'), $tab === 'riwayat']]" />
@if ($tab === 'riwayat')
    <x-ui.changes :rows="$changes" />
@elseif ($tab === 'lampiran')
    <x-document.related :doc="$doc" :chain="$chain" />
    <x-document.files :doc="$doc" :row="$row" :files="$files" />
@else
    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-x-8 gap-y-6 xl:grid-cols-[minmax(0,1fr)_300px]">
        <section class="kartu p-6"><x-document.body :doc="$doc" :values="$values" :lines="$lines" :totals="$totals" /></section>
        <aside class="space-y-6">
            <x-document.next :doc="$doc" :row="$row" :values="$values" :problem="$problem" />
            <x-document.approval :doc="$doc" :row="$row" :steps="$steps" />
        </aside>
    </div>
@endif
<x-document.void :doc="$doc" :row="$row" />
@endsection
