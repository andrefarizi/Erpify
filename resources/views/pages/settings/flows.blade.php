@extends('layouts.app')
@section('title', 'Alur persetujuan')
@section('main')
<x-ui.head title="Alur persetujuan" sub="Siapa yang harus menyetujui setiap jenis dokumen">@if ($free)<button type="button" data-dialog="alur-baru" class="tombol-utama"><x-ui.icon name="plus" />Buat alur</button>@endif</x-ui.head>
<div class="kartu overflow-x-auto p-2"><table class="tabel min-w-[900px] table-fixed">
    <colgroup><col style="width: 240px"><col><col style="width: 150px"><col style="width: 90px"></colgroup>
    <thead><tr><th>Dokumen</th><th>Langkah persetujuan</th><th class="angka">Rata-rata selesai</th><th>Aktif</th></tr></thead>
    <tbody>
        @foreach ($flows as $f)
            <tr class="relative hover:bg-abu-50"><td><a href="{{ route('flows.edit', $f->type) }}" class="font-semibold after:absolute after:inset-0">{{ $f->title }}</a></td><td class="truncate">{{ $f->text }}</td><td class="angka">{{ $f->average }}</td>
                <td><form method="post" action="{{ route('flows.toggle', $f->type) }}" class="relative z-10 flex" data-auto-submit>@csrf<input type="checkbox" class="saklar" @checked($f->active) aria-label="Aktifkan alur {{ $f->title }}"></form></td></tr>
        @endforeach
    </tbody>
</table></div>
@if ($free)
    <dialog id="alur-baru" class="m-auto w-full max-w-[460px] rounded-2xl p-6" aria-labelledby="alur-baru-judul">
        <h2 id="alur-baru-judul">Buat alur persetujuan</h2><p class="mt-2 text-abu-600">Pilih jenis dokumen yang belum punya alur sendiri.</p>
        <ul class="mt-4 max-h-80 overflow-y-auto">@foreach ($free as $type => $title)<li><a href="{{ route('flows.edit', $type) }}" class="flex h-11 items-center justify-between border-b border-abu-200 font-semibold hover:text-brand-600">{{ $title }}<x-ui.icon name="chevron-right" /></a></li>@endforeach</ul>
        <div class="mt-5 flex justify-end"><button type="button" class="tombol-putih" data-close>Kembali</button></div>
    </dialog>
@endif
@endsection
