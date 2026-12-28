@extends('layouts.app')
@section('title', 'Stok')
@section('main')
<x-ui.head title="Stok" sub="Jumlah barang saat ini di cabang ini, dalam satuan dasar.">@can('stock_transfers.create')<a href="{{ route('documents.create', 'transfer') }}" class="tombol-putih">Transfer stok</a>@endcan @can('stock_adjustments.create')<a href="{{ route('documents.create', 'penyesuaian') }}" class="tombol-putih">Sesuaikan stok</a>@endcan</x-ui.head>
<form class="flex flex-wrap items-center gap-3">
    <input type="search" name="q" value="{{ request('q') }}" class="isian max-w-xs" placeholder="Cari nama atau kode barang" aria-label="Cari">
    <label class="flex items-center gap-2"><input type="checkbox" name="menipis" value="1" @checked(request('menipis')) class="size-4 accent-brand-600">Hanya di bawah minimum</label>
    <button class="tombol-putih"><x-ui.icon name="search" />Cari</button>
</form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())<x-ui.empty title="Tidak ada yang cocok">Coba kata kunci lain, atau tambahkan produk di Data induk.</x-ui.empty>@else
    <table class="tabel"><thead><tr><th>Barang</th>@foreach ($warehouses as $w)<th class="angka">{{ $w }}</th>@endforeach<th class="angka">Total</th><th class="angka">Minimum</th><th class="angka">Nilai</th></tr></thead><tbody>
        @foreach ($rows as $r)
            <tr class="hover:bg-abu-50"><td><a href="{{ route('stock.card', $r->id) }}" class="font-semibold hover:text-brand-600">{{ $r->name }}</a><p class="text-xs text-abu-600">{{ $r->sku }}</p></td>
                @foreach ($warehouses as $id => $w)<td class="angka">{{ angka($balances[$r->id][$id] ?? 0) }}</td>@endforeach
                <td class="angka font-semibold {{ $r->qty < $r->min_stock ? 'text-merah-700' : '' }}">{{ angka($r->qty) }}</td><td class="angka text-abu-600">{{ angka($r->min_stock) }}</td><td class="angka">{{ rupiah($r->value) }}</td></tr>
        @endforeach
    </tbody></table>@endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
