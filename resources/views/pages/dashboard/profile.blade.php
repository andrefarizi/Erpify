@extends('layouts.app')
@section('title', 'Profil')
@section('main')
<x-ui.head title="Profil" sub="Akun, kata sandi, dan notifikasi Anda." />
<div class="grid items-start gap-6 xl:grid-cols-[1fr_400px]">
    <div class="space-y-6">
        <section class="kartu flex items-center gap-4 p-5">
            <x-ui.avatar :name="$user->name" size="size-16 text-lg/[26px]" />
            <div class="min-w-0"><h2>{{ $user->name }}</h2><p class="mt-0.5 text-abu-600">{{ $role }}, {{ session('branch') }}</p><p class="text-abu-600">{{ $user->email }}</p></div>
        </section>
        <section class="kartu p-5" id="sandi">
            <h2 class="flex h-9 items-center">Ubah kata sandi</h2>
            <form method="post" action="{{ route('profile.password') }}" class="mt-3 space-y-4">
                @csrf @method('put')
                <x-ui.field label="Kata sandi sekarang" name="sekarang" type="password" autocomplete="current-password" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Kata sandi baru" name="password" type="password" autocomplete="new-password" hint="Minimal 10 karakter, ada angka dan huruf" required />
                    <x-ui.field label="Ulangi kata sandi baru" name="password_confirmation" type="password" autocomplete="new-password" required />
                </div>
                <div class="flex items-center justify-between gap-4"><p class="text-xs/[18px] text-abu-600">{{ isset($user->data['sandi_diubah']) ? 'Terakhir diubah '.tanggal($user->data['sandi_diubah']) : 'Belum pernah diubah' }}</p><button class="tombol-utama">Simpan kata sandi</button></div>
            </form>
        </section>
    </div>
    <section class="kartu p-5" id="notifikasi">
        <h2 class="flex h-9 items-center">Notifikasi</h2>
        <form method="post" action="{{ route('profile.notifications') }}" class="mt-1">
            @csrf @method('put')
            @foreach (App\Documents\Notifications::KINDS as $key => $text)
                <label class="flex items-center justify-between gap-4 border-b border-abu-200 py-4">{{ $text }}<input type="checkbox" name="aktif[]" value="{{ $key }}" class="saklar" @checked(! in_array($key, $off, true))></label>
            @endforeach
            <button class="tombol-utama mt-4 w-full">Simpan</button>
        </form>
    </section>
</div>
@endsection
