@extends('layouts.base')
@section('title', 'Masuk')
@section('body')
<div class="grid min-h-screen bg-white lg:grid-cols-2">
    <div class="m-4 hidden flex-col justify-end rounded-2xl bg-brand-600 p-14 text-white lg:flex">
        <p class="max-w-lg text-[32px]/[42px] font-bold tracking-tight">Pembelian, stok, dan pembukuan dalam satu tempat</p>
        <p class="mt-4 max-w-md text-[15px]/6">Setiap barang yang masuk atau keluar langsung tercatat di stok dan pembukuan.</p>
    </div>
    <form method="post" class="m-auto w-full max-w-[360px] space-y-6 p-6">
        @csrf
        <x-ui.logo />
        <div><h1>Masuk</h1><p class="mt-1 text-abu-600">Gunakan akun yang dibuat oleh admin perusahaan Anda.</p></div>
        <x-ui.field label="Email" name="email" type="email" autocomplete="username" required autofocus />
        <x-ui.field label="Kata sandi" name="password" type="password" autocomplete="current-password" required />
        <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" class="size-4 accent-brand-600">Ingat saya di perangkat ini</label>
        <button class="tombol-utama h-12 w-full">Masuk</button>
    </form>
</div>
@endsection
