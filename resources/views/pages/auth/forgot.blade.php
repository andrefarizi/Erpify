@extends('layouts.auth')
@section('title', 'Atur ulang kata sandi')
@section('main')
<h1 class="mt-6">Atur ulang kata sandi</h1>
<p class="mt-1.5 text-abu-600">Masukkan email akun Anda. Kami kirim tautan yang berlaku 30 menit.</p>
@if (session('ok'))<x-ui.alert tone="success" :title="session('ok')" class="mt-6" />@endif
<form method="post" class="mt-6 space-y-6">
    @csrf
    <x-ui.field label="Email" name="email" type="email" class="isian-besar" autocomplete="username" required autofocus />
    <button class="tombol-besar">Kirim tautan</button>
</form>
<a href="{{ route('login') }}" class="mt-5 inline-flex h-10 items-center gap-1.5 px-4 font-semibold text-brand-600"><x-ui.icon name="chevron-left" />Kembali ke halaman masuk</a>
@endsection
