@extends('layouts.app')
@section('title', 'Pengguna')
@section('main')
<x-ui.head title="Pengguna" sub="Siapa saja yang bisa masuk, dan apa perannya di tiap cabang." />
<div class="kartu overflow-x-auto p-2"><table class="tabel"><thead><tr><th>Pengguna</th><th>Peran</th><th>Cabang</th><th>Status</th><th></th></tr></thead><tbody>
    @foreach ($rows as $r)<tr><td><p class="font-semibold">{{ $r->name }}</p><p class="text-xs text-abu-600">{{ $r->email }}</p></td><td>{{ $r->role }}</td><td>{{ $r->branch ?? 'Semua cabang' }}</td><td><x-ui.stamp :status="$r->is_active ? 'approved' : 'void'" :label="$r->is_active ? 'Aktif' : 'Nonaktif'" /></td>
        <td class="angka">@if ($r->id !== auth()->id())<form method="post" action="{{ route('users.toggle', $r->id) }}">@csrf<button class="font-semibold text-brand-600">{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif</td></tr>@endforeach
</tbody></table></div>
<form method="post" class="kartu space-y-4 p-5" autocomplete="off">@csrf<h2>Tambah pengguna</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"><x-ui.field label="Nama" name="name" required /><x-ui.field label="Email" name="email" type="email" required /><x-ui.field label="Kata sandi awal" name="password" type="password" autocomplete="new-password" hint="Minimal 10 karakter, ada huruf dan angka" required /><x-ui.field label="Peran" name="role_id" :options="$roles" required /><x-ui.field label="Cabang" name="branch_id" :options="$branches" hint="Kosongkan untuk semua cabang" /></div>
    <button class="tombol-utama">Tambah pengguna</button></form>
@endsection
