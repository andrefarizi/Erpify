@extends('layouts.app')
@section('title', 'Terima barang')
@section('main')
<x-ui.head title="Pesanan mana yang datang?" :back="route('documents.index', $doc->type)" :back-label="$doc->title" sub="Hanya pesanan yang sudah disetujui dan belum lengkap diterima." />
<div class="kartu p-2">
    @if ($orders->isEmpty())
        <x-ui.empty title="Tidak ada barang yang ditunggu">Penerimaan dibuat dari pesanan pembelian yang sudah disetujui.</x-ui.empty>
    @else
        <div class="overflow-x-auto"><table class="tabel min-w-[640px]"><thead><tr><th>Pesanan</th><th>Pemasok</th><th>Tanggal</th><th></th></tr></thead><tbody>
            @foreach ($orders as $o)
                <tr><td><x-document.number color="bg-modul-kuning" :value="$o->number" /></td><td class="font-semibold">{{ $o->party }}</td><td>{{ tanggal($o->doc_date) }}</td>
                    <td class="angka"><a href="{{ route('documents.create', [$doc->type, 'dari' => $o->number]) }}" class="tombol-putih">Terima barang</a></td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div>
@endsection
