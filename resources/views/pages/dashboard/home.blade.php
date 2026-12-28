@extends('layouts.app')
@section('title', 'Ringkasan')
@php($quick = array_filter([['Buat permintaan', 'shopping-cart', 'purchase_requisitions.create', route('documents.create', 'permintaan')], ['Terima barang', 'inbox', 'goods_receipts.create', route('documents.create', 'penerimaan')], ['Layar kasir', 'cash-register', 'kasir.create', route('cashier')], ['Semua modul', 'layout-grid', null, route('modules')]], fn ($q) => $q[2] === null || Gate::allows($q[2])))
@section('main')
<x-ui.head title="Ringkasan" :sub="now()->translatedFormat('l, j F Y')" />
<x-bento.grid>
    <x-bento.waiting :waiting="$waiting" />
    <x-bento.stat size="2x1" title="Nilai persediaan" :value="rupiah($value)" :note="'Semua gudang di cabang '.session('branch')" />
    <x-bento.stat title="Belum diterima" :value="$toReceive" note="pesanan yang sudah disetujui" />
    <x-bento.stat title="Di bawah minimum" :value="$low->count()" note="produk perlu dipesan" :danger="$low->isNotEmpty()" />
    <x-bento.tile size="2x2" title="Stok hampir habis">
        @forelse ($low->take(5) as $p)
            <x-bento.progress :label="$p->name" :text="angka($p->qty).' dari '.angka($p->min_stock)" :percent="$p->qty / $p->min_stock * 100" danger :href="Gate::allows('stock.view') ? route('stock.card', $p->id) : null" />
        @empty
            <p class="text-abu-600">Semua produk di atas batas minimum.</p>
        @endforelse
    </x-bento.tile>
    @foreach ($quick as [$label, $icon, , $url])<x-bento.action :label="$label" :icon="$icon" :href="$url" />@endforeach
</x-bento.grid>
@endsection
