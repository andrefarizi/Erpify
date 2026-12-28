@extends('layouts.app')
@section('title', 'Ringkasan')
@php($quick = collect([['Buat permintaan', 'shopping-cart', 'purchase_requisitions.create', route('documents.create', 'permintaan')], ['Terima barang', 'inbox', 'goods_receipts.create', route('documents.create', 'penerimaan')], ['Transfer stok', 'building-warehouse', 'stock_transfers.create', route('documents.create', 'transfer')], ['Lihat stok', 'package', 'stock.view', route('stock')]])->filter(fn ($q) => Gate::allows($q[2])))
@section('main')
<x-head title="Ringkasan" :sub="now()->translatedFormat('l, j F Y')" />
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    <section class="col-span-2 flex flex-col rounded-2xl bg-brand-600 p-5 text-white xl:row-span-2">
        <h2>Menunggu tindakan Anda</h2>
        <p class="my-2 text-5xl font-bold tracking-tight">{{ $waiting->count() }}</p>
        @forelse ($waiting->take(5) as $d)
            @php($doc = config('documents')[$d->type])
            <a href="{{ route('documents.show', [$d->type, $d->id]) }}" class="flex items-center gap-3 border-t border-white/20 py-3 hover:underline">
                <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $doc['flow'] === 'approval' ? 'Setujui' : 'Periksa dan posting' }} {{ $doc['one'] }}</span><span class="block truncate text-xs text-white/85">{{ $d->number ?? 'Draf' }}, {{ $d->party }}</span></span>
                @if ($d->total !== null)<span class="font-semibold">{{ rupiah($d->total) }}</span>@endif
                <x-icon name="chevron-right" />
            </a>
        @empty
            <p class="mt-auto text-white/85">Semua sudah diputuskan. Dokumen baru yang butuh keputusan Anda akan muncul di sini.</p>
        @endforelse
    </section>
    <section class="kartu col-span-2 p-5"><h2>Nilai persediaan</h2><p class="mt-2 text-4xl font-bold tracking-tight">{{ rupiah($value) }}</p><p class="mt-1 text-abu-600">Semua gudang di cabang {{ session('branch') }}</p></section>
    <section class="kartu p-5"><h2>Belum diterima</h2><p class="mt-2 text-4xl font-bold tracking-tight">{{ $toReceive }}</p><p class="mt-1 text-abu-600">pesanan yang sudah disetujui</p></section>
    <section class="kartu p-5"><h2>Di bawah minimum</h2><p class="mt-2 text-4xl font-bold tracking-tight {{ $low->isEmpty() ? '' : 'text-merah-700' }}">{{ $low->count() }}</p><p class="mt-1 text-abu-600">produk perlu dipesan</p></section>
    <section class="kartu col-span-2 p-5">
        <h2 class="mb-1">Stok hampir habis</h2>
        @forelse ($low->take(5) as $p)
            <a href="{{ route('stock.card', $p->id) }}" class="block border-b border-abu-200 py-2.5 last:border-0 hover:text-brand-600">
                <span class="flex justify-between gap-3"><span class="font-semibold">{{ $p->name }}</span><span class="whitespace-nowrap text-abu-600"><strong class="text-merah-700">{{ angka($p->qty) }}</strong> dari {{ angka($p->min_stock) }}</span></span>
                <span class="mt-1.5 block h-1.5 rounded-full bg-abu-100"><span class="block h-full rounded-full bg-merah-700" style="width: {{ max(2, min(100, $p->qty / $p->min_stock * 100)) }}%"></span></span>
            </a>
        @empty
            <p class="py-4 text-abu-600">Semua produk di atas batas minimum.</p>
        @endforelse
    </section>
    @if ($quick->isNotEmpty())
        <section class="col-span-2 grid grid-cols-2 gap-4">
            @foreach ($quick as [$label, $icon, , $url])
                <a href="{{ $url }}" class="kartu flex flex-col justify-between gap-6 p-5 font-semibold hover:border-brand-600"><span class="grid size-10 place-items-center rounded-[10px] bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-5" /></span>{{ $label }}</a>
            @endforeach
        </section>
    @endif
</div>
@endsection
