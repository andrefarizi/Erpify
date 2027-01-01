@extends('layouts.app')
@php
    $heading = $row ? 'Ubah '.$doc->one : ($doc->config['heading'] ?? $doc->config['create']);
    $bad = count(array_filter($errors->keys(), fn ($k) => $k !== 'aturan'));
    $locked = $doc->type === 'penerimaan'; // barisnya mengikuti pesanan
    $date = $doc->config['date'] ?? null;
    $columns = $doc->lineForm;
    $preview = $doc->totals($data, array_map($doc->calculate(...), array_filter($lines, is_array(...))));
    $percent = fn ($fields) => array_keys(array_filter($fields, fn ($f) => $f->arg === '%'));
@endphp
@section('title', $heading)
@section('main')
<form method="post" data-lines @if ($products) data-stock @endif action="{{ $row ? route('documents.update', [$doc->type, $row->id]) : route('documents.store', $doc->type) }}" class="space-y-6">
    @csrf
    @if ($row)@method('put')@endif
    @if ($source ?? null)<input type="hidden" name="dari" value="{{ $source->row->number }}">@endif
    <x-ui.head :title="$heading" :back="$row ? route('documents.show', [$doc->type, $row->id]) : route('documents.index', $doc->type)" :back-label="$row->number ?? $doc->title">
        <button name="aksi" value="draf" class="tombol-putih">Simpan sebagai draf</button>
        @can($doc->submitAbility())<button name="aksi" value="ajukan" class="tombol-utama">@unless ($bad)<x-ui.icon name="send" />@endunless{{ $doc->config['submit'] }}</button>@endcan
    </x-ui.head>
    @if ($bad)<x-ui.alert tone="danger" :title="'Belum bisa '.($doc->flow === 'approval' ? 'diajukan' : 'disimpan').', ada '.$bad.' isian yang perlu diperbaiki'">{{ $errors->first('lines') ?: 'Lengkapi isian bertanda merah di bawah.' }}</x-ui.alert>@endif
    <div class="kartu grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($doc->fields as $name => $f)
            <x-ui.field :field="$f" name="data[{{ $name }}]" :value="$data[$name] ?? ($name === $date ? today()->toDateString() : null)" :max="$name === $date ? today()->toDateString() : null" :readonly="$locked && $name === 'pesanan'" />
        @endforeach
    </div>
    <section class="kartu p-5">
        <h2 class="flex h-9 items-center">{{ $doc->config['lines']['title'] }}</h2>
        <div class="mt-3 overflow-x-auto"><table class="tabel table-fixed" style="min-width: {{ array_sum(array_map(fn ($c) => $c->width ?: 240, $columns)) + 66 }}px">
            <colgroup>@foreach ($columns as $c)<col @if ($c->width) style="width: {{ $c->width }}px" @endif>@endforeach<col style="width: 66px"></colgroup>
            <thead><tr>@foreach ($columns as $c)<th @class(['angka' => $c->right])>{{ $c->label }}</th>@endforeach<th></th></tr></thead>
            <tbody>@foreach (array_values($lines) as $i => $line)@include('pages.documents.line')@endforeach</tbody>
        </table></div>
        @unless ($locked)
            <button type="button" data-add class="tombol-teks mt-3"><x-ui.icon name="plus" />{{ $doc->config['lines']['add'] }}</button>
            <template>@include('pages.documents.line', ['i' => '__i__', 'line' => []])</template>
        @endunless
    </section>
    <div class="flex flex-wrap items-start justify-between gap-x-10 gap-y-6">
        <label class="block max-w-[768px] min-w-0 flex-1 basis-80"><span class="mb-1 block text-xs/[18px] font-semibold">Catatan</span><input name="data[catatan]" value="{{ old('data.catatan', $data['catatan'] ?? '') }}" maxlength="1000" class="isian" placeholder="Tulis catatan untuk penyetuju atau penerima"></label>
        @if ($doc->config['totals'] ?? null)<div data-totals-box><x-document.totals :totals="$preview" /></div>@endif
    </div>
    <script type="application/json" data-rules>{!! json_encode(['formulas' => (object) $doc->formulas(), 'percent' => $percent($doc->columns), 'total' => $doc->config['total'] ?? null, 'totals' => (object) ($doc->config['totals'] ?? []), 'data' => (object) array_filter($data, is_scalar(...)), 'percentData' => $percent($doc->known)], JSON_HEX_TAG) !!}</script>
    @if ($products)<script type="application/json" data-products>@json($products)</script>@endif
</form>
@endsection
