@extends('layouts.app')
@section('title', 'Hak akses')
@php
    $actions = ['view' => 'Lihat', 'create' => 'Buat', 'approve' => 'Setujui atau posting', 'void' => 'Batalkan'];
    $others = ['master_data.view' => 'Lihat data induk', 'master_data.manage' => 'Ubah data induk', 'stock.view' => 'Lihat stok', 'journals.view' => 'Lihat jurnal dan laporan', 'users.manage' => 'Kelola pengguna dan hak akses', 'audit_logs.view' => 'Lihat riwayat perubahan'];
    // Dokumen stok diatur per jenis, dokumen lain diatur sekaligus per modul.
    $groups = array_map(fn ($m) => 'Semua dokumen '.$m['title'], App\Support\Modules::withRecords());
    foreach (App\Support\Modules::documents() as $d) {
        if (! $d->isRecord) {
            $groups = [$d->table => $d->title] + $groups;
        }
    }
    // Hak yang belum punya halaman tetap dikirim ulang supaya tidak hilang saat disimpan.
    $hidden = $codes->reject(fn ($c) => isset($others[$c]) || isset($groups[Str::before($c, '.')]))->intersect($granted);
@endphp
@section('main')
<x-ui.head title="Hak akses" sub="Pilih peran, lalu centang apa saja yang boleh dilakukan." />
<div class="flex flex-wrap items-center gap-2">
    @foreach ($roles as $r)<a href="{{ route('roles', ['peran' => $r->id]) }}" @if ($r->id === $role?->id) aria-current="true" @endif class="flex h-8 items-center rounded-full px-3 text-xs font-semibold {{ $r->id === $role?->id ? 'bg-brand-600 text-white' : 'border border-abu-300 bg-white' }}">{{ $r->name }}</a>@endforeach
    <form method="post" action="{{ route('roles') }}" class="flex gap-2">@csrf<input name="name" class="isian h-8 w-44" placeholder="Nama peran baru" aria-label="Nama peran baru" required><button class="tombol-putih h-8">Buat peran</button></form>
</div>
@if ($role)
<form method="post" action="{{ route('roles.update', $role->id) }}" class="space-y-6">@csrf @method('put')
    @foreach ($hidden as $c)<input type="hidden" name="codes[]" value="{{ $c }}">@endforeach
    <div class="kartu overflow-x-auto p-2"><table class="tabel"><thead><tr><th>Dokumen</th>@foreach ($actions as $a)<th class="text-center!">{{ $a }}</th>@endforeach</tr></thead><tbody>
        @foreach ($groups as $group => $title)<tr><td class="font-semibold">{{ $title }}</td>@foreach ($actions as $key => $a)<td class="text-center"><input type="checkbox" name="codes[]" value="{{ "$group.$key" }}" @checked(in_array("$group.$key", $granted, true)) class="size-4 accent-brand-600" aria-label="{{ $a }} {{ $title }}"></td>@endforeach</tr>@endforeach
    </tbody></table></div>
    <div class="kartu grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($others as $code => $label)<label class="flex items-center gap-2"><input type="checkbox" name="codes[]" value="{{ $code }}" @checked(in_array($code, $granted, true)) class="size-4 accent-brand-600">{{ $label }}</label>@endforeach</div>
    <button class="tombol-utama">Simpan hak akses {{ $role->name }}</button>
</form>@endif
@endsection
