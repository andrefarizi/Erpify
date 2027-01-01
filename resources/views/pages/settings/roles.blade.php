@extends('layouts.app')
@section('title', 'Hak akses: '.$role->name)
@php($actions = ['view' => 'Lihat', 'create' => 'Buat', 'approve' => 'Setujui', 'void' => 'Batalkan'])
@section('main')
<form method="post" action="{{ route('roles.update', $role->id) }}" class="space-y-6">
    @csrf @method('put')
    <x-ui.head :title="'Hak akses: '.$role->name" :back="route('masters.index', 'peran')" back-label="Peran" :sub="'Dipakai '.$users.' pengguna. Perubahan berlaku saat mereka membuka halaman berikutnya.'">
        <button type="button" data-dialog="salin" class="tombol-putih">Salin dari peran lain</button><button class="tombol-utama">Simpan hak akses</button>
    </x-ui.head>
    <div class="kartu overflow-x-auto p-2"><table class="tabel min-w-[720px] table-fixed">
        <colgroup><col>@foreach ($actions as $a)<col style="width: 120px">@endforeach</colgroup>
        <thead><tr><th>Dokumen</th>@foreach ($actions as $a)<th class="text-center!">{{ $a }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($groups as $group => $rows)
                <tr class="bg-abu-50"><td class="font-semibold" colspan="5">{{ $group }}</td></tr>
                @foreach ($rows as $title => $codes)
                    <tr class="hover:bg-abu-50"><td>{{ $title }}</td>@foreach ($actions as $key => $a)<td class="text-center">@isset($codes[$key])<input type="checkbox" name="codes[]" value="{{ $codes[$key] }}" @checked(in_array($codes[$key], $granted, true)) class="kotak align-middle" aria-label="{{ $a }} {{ $title }}">@endisset</td>@endforeach</tr>
                @endforeach
            @endforeach
        </tbody>
    </table></div>
    @if ($risky)
        <x-ui.alert tone="warning" :title="'Peran ini bisa membuat sekaligus menyetujui '.Str::lower(implode(', ', array_map(fn ($d) => $d->title, array_slice($risky, 0, 3)))).(count($risky) > 3 ? ', dan '.(count($risky) - 3).' dokumen lain' : '')">Pisahkan kedua hak ini supaya setiap {{ $risky[0]->one }} selalu diperiksa orang lain.</x-ui.alert>
    @endif
</form>
<dialog id="salin" class="m-auto w-full max-w-[460px] rounded-2xl p-6" aria-labelledby="salin-judul">
    <form>
        <input type="hidden" name="peran" value="{{ $role->id }}">
        <h2 id="salin-judul">Salin dari peran lain</h2><p class="mt-2 text-abu-600">Centangnya diganti dengan milik peran yang dipilih. Belum tersimpan sebelum Anda menekan Simpan hak akses.</p>
        <div class="mt-5"><x-ui.field label="Peran" name="salin" :options="$roles->where('id', '<>', $role->id)->pluck('name', 'id')->all()" required /></div>
        <div class="mt-5 flex justify-end gap-2"><button type="button" class="tombol-putih" data-close>Kembali</button><button class="tombol-utama">Salin</button></div>
    </form>
</dialog>
@endsection
