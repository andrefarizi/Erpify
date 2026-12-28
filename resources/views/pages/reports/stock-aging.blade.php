@extends('layouts.app')
@section('title', 'Umur stok')
@section('main')
<x-ui.head title="Umur stok" sub="Berapa lama barang sudah tersimpan, dengan anggapan barang yang masuk lebih dulu keluar lebih dulu." />
@if ($report === null)@include('pages.reports.engine-off')@elseif (! $report['rows'])<div class="kartu"><x-ui.empty title="Belum ada stok">Umur stok dihitung dari barang yang ada di gudang.</x-ui.empty></div>@else
<div class="kartu overflow-x-auto p-2"><table class="tabel"><thead><tr><th>Barang</th><th class="angka">0 sampai 30 hari</th><th class="angka">31 sampai 60 hari</th><th class="angka">61 sampai 90 hari</th><th class="angka">Di atas 90 hari</th><th class="angka">Total</th><th class="angka">Paling lama</th></tr></thead><tbody>
    @foreach ($report['rows'] as $r)<tr class="hover:bg-abu-50"><td><a href="{{ route('stock.card', $r['product_id']) }}" class="font-semibold hover:text-brand-600">{{ $r['name'] }}</a><p class="text-xs text-abu-600">{{ $r['sku'] }}</p></td>@foreach ($r['buckets'] as $b)<td class="angka {{ $loop->last && $b > 0 ? 'font-semibold text-merah-700' : '' }}">{{ $b > 0 ? angka($b) : '-' }}</td>@endforeach<td class="angka font-semibold">{{ angka($r['qty']) }}</td><td class="angka">{{ $r['oldest_days'] }} hari</td></tr>@endforeach
</tbody></table></div>@endif
@endsection
