@extends('layouts.auth')
@section('title', 'Buat kata sandi')
@section('main')
<h1 class="mt-6">Buat kata sandi baru</h1>
<p class="mt-1.5 text-abu-600">Minimal 10 huruf, campur huruf dan angka.</p>
<form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-ui.field label="Email" name="email" type="email" class="isian-besar" :value="$email" autocomplete="username" required />
    <x-ui.field label="Kata sandi baru" name="password" type="password" class="isian-besar" autocomplete="new-password" required autofocus />
    <x-ui.field label="Ulangi kata sandi" name="password_confirmation" type="password" class="isian-besar" autocomplete="new-password" required />
    <button class="tombol-besar">Simpan kata sandi</button>
</form>
@endsection
