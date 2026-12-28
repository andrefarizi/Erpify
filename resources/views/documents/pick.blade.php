@extends('layouts.app')
@section('title', 'Terima barang')
@section('main')
<x-head title="Pesanan mana yang datang?" :back="route('documents.index', $type)" :back-label="$doc->title" sub="Hanya pesanan yang sudah disetujui dan belum lengkap diterima." />
<div class="kartu overflow-x-auto p-2">
    @if ($orders->isEmpty())
        <x-empty title="Tidak ada barang yang ditunggu">Penerimaan dibuat dari pesanan pembelian yang sudah disetujui.</x-empty>
    @else
        <table class="tabel"><thead><tr><th>Pesanan</th><th>Pemasok</th><th>Tanggal</th><th></th></tr></thead><tbody>
            @foreach ($orders as $o)
                <tr><td><x-number color="bg-modul-pembelian" :value="$o->number" /></td><td class="font-semibold">{{ $o->party }}</td><td>{{ tanggal($o->doc_date) }}</td>
                    <td class="angka"><a href="{{ route('documents.create', [$type, 'dari' => $o->id]) }}" class="tombol-putih">Terima barang</a></td></tr>
            @endforeach
        </tbody></table>
    @endif
</div>
@endsection
