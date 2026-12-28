@extends('layouts.app')
@section('title', ($row ? 'Ubah ' : 'Buat ').$doc->one)
@php($total = $doc->config['total'] ?? null)
@php($sum = $total && preg_match('/[*+-]/', $total))
@section('main')
<form method="post" data-lines data-total-formula="{{ $total }}" action="{{ $row ? route('documents.update', [$doc->type, $row->id]) : route('documents.store', $doc->type) }}" class="space-y-6">
    @csrf
    @if ($row)@method('put')@endif
    @if ($source)<input type="hidden" name="dari" value="{{ $source->id }}">@endif
    <x-document.form-head :doc="$doc" :row="$row" />
    @if ($source)<x-ui.alert :title="'Dibuat dari '.$source->number">Isian yang sama sudah disalin. Periksa lagi sebelum menyimpan.</x-ui.alert>@endif
    <div class="kartu grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($doc->fields as $name => $f)<x-ui.field :field="$f" name="data[{{ $name }}]" :value="$data[$name] ?? null" />@endforeach
        <x-ui.field label="Tanggal" name="doc_date" type="date" :value="$row->doc_date ?? today()->toDateString()" :max="today()->toDateString()" required />
    </div>
    <section class="kartu overflow-x-auto p-5">
        <h2 class="mb-3">{{ $doc->config['lines'][0] }}</h2>
        <table class="tabel">
            <thead><tr>@foreach ($doc->columns as $f)<th class="min-w-32">{{ $f->label }}</th>@endforeach @if ($sum)<th class="angka w-36">Total</th>@endif<th class="w-12"></th></tr></thead>
            <tbody>@foreach (array_values($lines) as $i => $line)@include('pages.documents.line-record')@endforeach</tbody>
        </table>
        <button type="button" data-add class="tombol-teks mt-2"><x-ui.icon name="plus" />Tambah baris</button>
        <template>@include('pages.documents.line-record', ['i' => '__i__', 'line' => []])</template>
        @if ($total)<p class="mt-4 flex items-center justify-end gap-6 text-abu-600">Total<strong data-total class="text-lg text-abu-900"></strong></p>@endif
    </section>
</form>
@endsection
