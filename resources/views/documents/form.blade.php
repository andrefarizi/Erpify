@extends('layouts.app')
@section('title', ($row ? 'Ubah ' : 'Buat ').$doc->one)
@php
    $receipt = $type === 'penerimaan';
    $old = old('lines');
    $items = $old ? collect($old)->map(fn ($l) => (object) $l) : $lines;
    if ($receipt && $old) {
        $items = $lines->map(fn ($l) => (object) (['qty' => collect($old)->firstWhere('po_line_id', $l->po_line_id)['qty'] ?? 0] + (array) $l));
    }
    if ($items->isEmpty()) {
        $items = collect([(object) []]);
    }
    $priced = in_array('unit_price', $doc->line, true);
@endphp
@section('main')
<form method="post" data-lines action="{{ $row ? route('documents.update', [$type, $row->id]) : route('documents.store', $type) }}" class="space-y-6">
    @csrf
    @if ($row)@method('put')@endif
    @if ($receipt)<input type="hidden" name="po_id" value="{{ $from }}">@endif
    <x-head :title="($row ? 'Ubah ' : 'Buat ').$doc->one" :back="$row ? route('documents.show', [$type, $row->id]) : route('documents.index', $type)" :back-label="$row->number ?? $doc->title">
        <button name="aksi" value="draf" class="tombol-putih">Simpan sebagai draf</button>
        @if ($doc->flow === 'approval')
            <button name="aksi" value="ajukan" class="tombol-utama">Ajukan</button>
        @elsecan("$doc->table.approve")
            <button name="aksi" value="ajukan" class="tombol-utama">Posting {{ $doc->one }}</button>
        @endif
    </x-head>
    @if ($errors->any() && ! $errors->has('aturan'))
        <x-alert tone="danger" title="Ada isian yang perlu diperbaiki"><ul>@foreach (array_unique($errors->all()) as $e)<li>{{ $e }}</li>@endforeach</ul></x-alert>
    @endif
    <div class="kartu grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
        <x-field label="Tanggal" name="doc_date" type="date" :value="$row->doc_date ?? today()->toDateString()" :max="today()->toDateString()" required />
        @foreach ($doc->fields as $name => [$label, $kind, $rule])
            @if ($kind === 'text')
                <x-field :label="$label" :name="$name" :value="$row->$name ?? null" :required="str_contains($rule, 'required')" />
            @else
                <x-field :label="$label" :name="$name" :value="$row->$name ?? null" :options="$options[$kind]()" required />
            @endif
        @endforeach
    </div>
    <section class="kartu overflow-x-auto p-5">
        <h2 class="mb-3">Barang</h2>
        <table class="tabel">
            <thead><tr>
                <th class="min-w-60">Barang</th>
                @if ($receipt)<th class="angka">Dipesan</th><th class="angka">Belum diterima</th>@endif
                <th class="w-36 min-w-28">{{ $receipt ? 'Diterima sekarang' : ($type === 'penyesuaian' ? 'Tambah atau kurang' : 'Jumlah') }}</th><th class="w-40 min-w-32">Satuan</th>
                @if ($priced)<th class="w-40 min-w-32">Harga satuan</th><th class="angka w-36">Total</th>@endif
                @if ($type === 'penyesuaian')<th class="w-44 min-w-32">Nilai total</th>@endif
                @unless ($receipt)<th class="w-12"></th>@endunless
            </tr></thead>
            <tbody>
                @foreach ($items->values() as $i => $line)
                    @include($receipt ? 'documents.line-receipt' : 'documents.line')
                @endforeach
            </tbody>
        </table>
        @unless ($receipt)
            <button type="button" data-add class="tombol-teks mt-2"><x-icon name="plus" />Tambah baris</button>
            <template>@include('documents.line', ['i' => '__i__', 'line' => (object) []])</template>
        @endunless
        @if ($type === 'penyesuaian')<p class="mt-2 text-xs text-abu-600">Pakai angka minus untuk mengurangi stok. Nilai total hanya diisi untuk barang yang bertambah.</p>@endif
        @if ($priced)<p class="mt-4 flex items-center justify-end gap-6 text-abu-600">Total sebelum PPN<strong data-total class="text-lg text-abu-900"></strong></p>@endif
    </section>
    <script type="application/json" data-products>@json($products)</script>
</form>
@endsection
