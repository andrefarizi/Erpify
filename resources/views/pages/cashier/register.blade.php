@extends('layouts.app')
@section('title', 'Layar kasir')
@section('main')
<x-ui.head title="Layar kasir" sub="Ketuk barang untuk menambah, lalu pilih cara bayar."><a href="{{ route('documents.index', 'transaksi') }}" class="tombol-putih">Lihat transaksi</a></x-ui.head>
@if ($done)
    <x-ui.alert tone="success" title="Pembayaran {{ rupiah($done->amount) }} diterima">
        @php($paid = json_decode($done->data))
        @if ($paid->diterima)Kembali <strong class="text-abu-900">{{ rupiah($paid->diterima - $done->amount) }}</strong>. @endif
        <a href="{{ route('documents.show', ['transaksi', $done->id]) }}" class="font-semibold text-brand-600">Buka struk {{ $done->number }}</a>
    </x-ui.alert>
@endif
@if (! $registers)
    <x-ui.alert tone="warning" title="Belum ada mesin kasir">Tambahkan dulu di <a href="{{ route('masters.create', 'mesin-kasir') }}" class="font-semibold text-brand-600">data mesin kasir</a>.</x-ui.alert>
@endif
<form method="post" action="{{ route('cashier') }}" data-cashier class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
    @csrf
    <section class="space-y-4">
        <input type="search" data-find class="isian h-12" placeholder="Pindai barcode atau cari barang" aria-label="Cari barang" autofocus>
        @if ($products->isEmpty())<div class="kartu"><x-ui.empty title="Belum ada barang yang dijual">Isi harga jual produk di Data induk.</x-ui.empty></div>@endif
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
            @foreach ($products as $p)
                <button type="button" data-product="{{ $p->id }}" data-name="{{ $p->name }}" data-code="{{ $p->sku }}" data-amount="{{ $p->price + 0 }}" class="kartu flex min-h-32 flex-col justify-between gap-3 p-4 text-left hover:border-brand-600">
                    <span class="grid size-9 place-items-center rounded-[10px] bg-brand-50 text-brand-600"><x-ui.icon name="package" class="size-5" /></span>
                    <span><span class="block font-semibold">{{ $p->name }}</span><span class="text-xs text-abu-600">{{ rupiah($p->price) }}</span></span>
                </button>
            @endforeach
        </div>
        <p data-none hidden class="text-abu-600">Tidak ada barang yang cocok.</p>
    </section>
    <section class="kartu space-y-4 p-5 lg:sticky lg:top-6" aria-label="Belanjaan">
        <h2>Belanjaan</h2>
        @if ($errors->any() && ! $errors->has('aturan'))<x-ui.alert tone="danger" title="Belum bisa dibayar">{{ $errors->first() }}</x-ui.alert>@endif
        <ul data-cart class="divide-y divide-abu-200"></ul>
        <p data-empty class="py-8 text-center text-abu-600">Pindai atau ketuk barang pertama.</p>
        <template>
            <li class="flex items-center gap-3 py-3"><span class="min-w-0 flex-1"><span data-name class="block truncate font-semibold"></span><span data-price class="text-xs text-abu-600"></span></span>
                <button type="button" data-less class="tombol-putih size-8 p-0" aria-label="Kurangi"><x-ui.icon name="minus" /></button><input type="number" min="1" max="9999" class="isian h-8 w-14 px-1 text-center" aria-label="Jumlah"><button type="button" data-more class="tombol-putih size-8 p-0" aria-label="Tambah"><x-ui.icon name="plus" /></button></li>
        </template>
        <p class="flex items-baseline justify-between border-t border-abu-200 pt-4 text-abu-600">Total<strong data-sum class="text-2xl text-abu-900" aria-live="polite">Rp0</strong></p>
        <x-ui.field label="Pelanggan" name="pelanggan" placeholder="Pelanggan umum" maxlength="200" />
        <x-ui.field label="Mesin" name="mesin" :options="$registers" :value="array_key_first($registers)" required />
        <x-ui.field label="Cara bayar" name="bayar" :options="$payments" value="Tunai" required />
        <div data-cash><x-ui.field label="Uang diterima" name="diterima" type="number" min="0" step="any" /><p class="mt-2 flex justify-between text-abu-600">Kembali<strong data-change class="text-abu-900">Rp0</strong></p></div>
        <button class="tombol-utama h-12 w-full text-[15px]">Bayar</button>
    </section>
</form>
@endsection
