@extends('layouts.app')
@section('title', ($row ? 'Ubah ' : 'Buat ').$doc->one)
@php
    $receipt = $doc->type === 'penerimaan';
    $adjust = $doc->type === 'penyesuaian';
    $old = old('lines');
    $items = $old ? collect($old)->map(fn ($l) => (object) $l) : $lines;
    if ($receipt && $old) {
        $items = $lines->map(fn ($l) => (object) (['qty' => collect($old)->firstWhere('po_line_id', $l->po_line_id)['qty'] ?? 0] + (array) $l));
    }
    if ($items->isEmpty()) {
        $items = collect([(object) []]);
    }
    $priced = in_array('unit_price', $doc->config['line'], true);
@endphp
@section('main')
<form method="post" data-lines data-stock data-total-formula="{{ $priced ? 'qty*unit_price' : '' }}" action="{{ $row ? route('documents.update', [$doc->type, $row->id]) : route('documents.store', $doc->type) }}" class="space-y-6">
    @csrf
    @if ($row)@method('put')@endif
    @if ($receipt)<input type="hidden" name="po_id" value="{{ $from }}">@endif
    <x-document.form-head :doc="$doc" :row="$row" />
    <div class="kartu grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.field label="Tanggal" name="doc_date" type="date" :value="$row->doc_date ?? today()->toDateString()" :max="today()->toDateString()" required />
        @foreach ($doc->fields as $name => $f)<x-ui.field :field="$f" :name="$name" :value="$row->$name ?? null" />@endforeach
    </div>
    <section class="kartu overflow-x-auto p-5">
        <h2 class="mb-3">Barang</h2>
        <table class="tabel">
            <thead><tr>
                <th class="min-w-60">Barang</th>
                @if ($receipt)<th class="angka">Dipesan</th><th class="angka">Belum diterima</th>@endif
                <th class="w-36 min-w-28">{{ $receipt ? 'Diterima sekarang' : ($adjust ? 'Tambah atau kurang' : 'Jumlah') }}</th><th class="w-40 min-w-32">Satuan</th>
                @if ($priced)<th class="w-40 min-w-32">Harga satuan</th><th class="angka w-36">Total</th>@endif
                @if ($adjust)<th class="w-44 min-w-32">Nilai total</th>@endif
                @unless ($receipt)<th class="w-12"></th>@endunless
            </tr></thead>
            <tbody>
                @foreach ($items->values() as $i => $line)
                    @include($receipt ? 'pages.documents.line-receipt' : 'pages.documents.line-stock')
                @endforeach
            </tbody>
        </table>
        @unless ($receipt)
            <button type="button" data-add class="tombol-teks mt-2"><x-ui.icon name="plus" />Tambah baris</button>
            <template>@include('pages.documents.line-stock', ['i' => '__i__', 'line' => (object) []])</template>
        @endunless
        @if ($adjust)<p class="mt-2 text-xs text-abu-600">Pakai angka minus untuk mengurangi stok. Nilai total hanya diisi untuk barang yang bertambah.</p>@endif
        @if ($priced)<p class="mt-4 flex items-center justify-end gap-6 text-abu-600">Total sebelum PPN<strong data-total class="text-lg text-abu-900"></strong></p>@endif
    </section>
    <script type="application/json" data-products>@json($products)</script>
</form>
@endsection
