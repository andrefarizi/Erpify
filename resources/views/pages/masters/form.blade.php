@extends('layouts.app')
@section('title', ($row ? 'Ubah ' : 'Tambah ').$master->one)
@php($bad = count(array_filter($errors->keys(), fn ($k) => $k !== 'aturan')))
@section('main')
<form method="post" action="{{ $row ? route('masters.update', [$master->type, $row->id]) : route('masters.store', $master->type) }}" class="space-y-6">
    @csrf
    @if ($row)@method('put')@endif
    <x-ui.head :title="($row ? 'Ubah ' : 'Tambah ').$master->one" :back="$row ? route('masters.show', [$master->type, $row->id]) : route('masters.index', $master->type)" :back-label="$row->name ?? $master->title">
        <a href="{{ $row ? route('masters.show', [$master->type, $row->id]) : route('masters.index', $master->type) }}" class="tombol-putih">Batal</a>
        <button class="tombol-utama">Simpan {{ $master->one }}</button>
    </x-ui.head>
    @if ($bad)<x-ui.alert tone="danger" :title="'Belum bisa disimpan, ada '.$bad.' isian yang perlu diperbaiki'">Lengkapi isian bertanda merah di bawah.</x-ui.alert>@endif
    @foreach ($master->sections as $title => $fields)
        <section class="kartu p-5">
            <h2 class="flex h-9 items-center">{{ $title }}</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($fields as $name => $f)
                    <x-ui.field :field="$f" :name="$name" :value="$values[$name] ?? null" :icon="$name === 'barcode' ? 'barcode' : null" :disabled="$row && $name === 'satuan_dasar'" />
                @endforeach
            </div>
        </section>
    @endforeach
    @if ($master->type === 'produk')
        <section class="kartu p-5" data-units>
            <h2 class="flex h-9 items-center">Satuan lain</h2>
            <div class="mt-3 overflow-x-auto"><table class="tabel min-w-[640px] table-fixed">
                <colgroup><col style="width: 200px"><col style="width: 160px"><col><col style="width: 66px"></colgroup>
                <thead><tr><th>Satuan</th><th>Isi</th><th>Contoh</th><th></th></tr></thead>
                <tbody>@foreach (old('units', array_map(fn ($u) => ['satuan' => $u->name, 'isi' => $u->factor + 0], $productUnits) ?: [[]]) as $i => $u)@include('pages.masters.unit')@endforeach</tbody>
            </table></div>
            <button type="button" data-add class="tombol-teks mt-3"><x-ui.icon name="plus" />Tambah satuan</button>
            <template>@include('pages.masters.unit', ['i' => '__i__', 'u' => []])</template>
        </section>
    @endif
</form>
@endsection
