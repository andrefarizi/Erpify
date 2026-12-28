@extends('layouts.app')
@section('title', 'Neraca saldo')
@section('main')
<x-ui.head title="Neraca saldo" :sub="'Cabang '.session('branch').', sampai '.tanggal($until, 'j F Y')"><button type="button" onclick="print()" class="tombol-putih"><x-ui.icon name="printer" />Cetak</button></x-ui.head>
<form class="tak-cetak flex items-end gap-2"><div class="w-48"><x-ui.field label="Sampai tanggal" name="sampai" type="date" :value="$until" /></div><button class="tombol-putih">Tampilkan</button></form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())<x-ui.empty title="Belum ada jurnal sampai tanggal ini">Pilih tanggal lain.</x-ui.empty>@else
    <table class="tabel"><thead><tr><th>Kode</th><th>Akun</th><th class="angka">Debit</th><th class="angka">Kredit</th></tr></thead>
        <tbody>@foreach ($rows as $r)<tr><td class="text-abu-600">{{ $r->code }}</td><td class="font-semibold">{{ $r->name }}</td><td class="angka">{{ $r->debit > 0 ? rupiah($r->debit) : '' }}</td><td class="angka">{{ $r->credit > 0 ? rupiah($r->credit) : '' }}</td></tr>@endforeach</tbody>
        <tfoot><tr><td></td><td>Total</td><td class="angka">{{ rupiah($rows->sum('debit')) }}</td><td class="angka">{{ rupiah($rows->sum('credit')) }}</td></tr></tfoot></table>@endif
</div>
@endsection
