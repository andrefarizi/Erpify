@extends('layouts.auth')
@section('title', 'Masuk')
@section('main')
<h1 class="mt-6">Masuk</h1>
<p class="mt-1.5 text-abu-600">Gunakan akun yang dibuat oleh admin perusahaan Anda.</p>
@if (session('ok'))<x-ui.alert tone="success" :title="session('ok')" class="mt-6" />@endif
<form method="post" class="mt-6 space-y-6">
    @csrf
    <x-ui.field label="Email" name="email" type="email" class="isian-besar" autocomplete="username" required autofocus />
    <x-ui.field label="Kata sandi" name="password" type="password" class="isian-besar" autocomplete="current-password" required />
    <button class="tombol-besar">Masuk</button>
</form>
<a href="{{ route('password.request') }}" class="mt-5 flex h-10 items-center justify-center font-semibold text-brand-600">Lupa kata sandi</a>
@endsection
