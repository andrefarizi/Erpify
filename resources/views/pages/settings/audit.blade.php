@extends('layouts.app')
@section('title', 'Riwayat perubahan')
@section('main')
<x-ui.head title="Riwayat perubahan" sub="Semua perubahan data tercatat dan tidak bisa dihapus"><a href="{{ route('audit.export', request()->query()) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh</a></x-ui.head>
<form class="flex flex-wrap items-center gap-2" data-auto-submit>
    <x-ui.search placeholder="Cari dokumen atau pelaku" />
    <x-ui.select label="Pengguna" name="pengguna" :options="['' => 'Semua pengguna'] + $users" :value="request('pengguna')" />
    <x-ui.select label="Data" name="data" :options="$kinds" :value="request('data')" />
    <x-ui.select label="Waktu" name="hari" :options="$days" :value="request('hari', 7)" />
</form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())
        <x-ui.empty title="Tidak ada perubahan yang cocok">Coba rentang waktu yang lebih panjang atau kata kunci lain.</x-ui.empty>
    @else
        <table class="tabel min-w-[1100px] table-fixed">
            <colgroup><col style="width: 130px"><col style="width: 190px"><col style="width: 170px"><col style="width: 220px"><col style="width: 180px"><col style="width: 110px"><col style="width: 110px"></colgroup>
            <thead><tr><th>Waktu</th><th>Pelaku</th><th>Data</th><th>Nomor atau nama</th><th>Yang berubah</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr><td class="text-abu-600">{{ tanggal($r->at, 'j M, H.i') }}</td><td><span class="flex items-center gap-2 font-semibold"><x-ui.avatar :name="$r->who" /><span class="truncate">{{ $r->who }}</span></span></td><td class="truncate">{{ $r->kind }}</td>
                        <td class="truncate font-semibold">@if ($r->url)<a href="{{ $r->url }}" class="text-brand-600 hover:underline">{{ $r->name }}</a>@else{{ $r->name }}@endif</td>
                        <td class="truncate font-semibold" title="{{ $r->what }}">{{ $r->what }}</td><td class="truncate text-abu-600" title="{{ $r->before }}">{{ $r->before }}</td><td class="truncate" title="{{ $r->after }}">{{ $r->after }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
