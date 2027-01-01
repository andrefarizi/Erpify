@extends('layouts.base')
@section('body')
<div class="min-h-screen bg-white lg:flex">
    <div class="sticky top-0 hidden h-screen w-1/2 p-4 lg:block">
        <div class="relative h-full overflow-hidden rounded-2xl bg-brand-600 px-14 pt-[72px] text-white">
            <p class="max-w-[520px] text-[32px]/[42px] font-bold tracking-tight">Pembelian, stok, penjualan, dan keuangan dalam satu tempat</p>
            <p class="mt-[54px] max-w-[460px] text-[15px]/6">Setiap barang yang masuk atau keluar langsung tercatat di stok dan pembukuan.</p>
            <img src="{{ asset('images/cuplikan.webp') }}" alt="" width="893" height="683" class="absolute top-[330px] left-14 max-w-none rounded-tl-2xl">
        </div>
    </div>
    <main class="grid min-h-screen flex-1 place-items-center px-6 py-10"><div class="w-full max-w-[360px]"><x-ui.logo />@yield('main')</div></main>
</div>
@endsection
