@extends('layouts.app')
@section('title', 'Nomor dokumen')
@section('main')
<form method="post" action="{{ route('numbers') }}" class="space-y-6" id="nomor">
    @csrf @method('put')
    <x-ui.head title="Nomor dokumen" sub="Nomor diberikan saat dokumen diajukan, jadi tidak ada nomor yang terlewat"><button class="tombol-utama">Simpan perubahan</button></x-ui.head>
</form>
<form data-auto-submit>@if ($all)<input type="hidden" name="semua" value="1">@endif<x-ui.select label="Cabang" name="cabang" :options="$branches->mapWithKeys(fn ($b) => [$b->id => 'Cabang '.$b->name])->all()" :value="$branch->id" /></form>
<div class="kartu overflow-x-auto p-2"><table class="tabel min-w-[1050px] table-fixed">
    <colgroup><col style="width: 305px"><col style="width: 130px"><col style="width: 278px"><col style="width: 170px"><col></colgroup>
    <thead><tr><th>Dokumen</th><th>Awalan</th><th>Pola</th><th>Mulai ulang</th><th>Contoh berikutnya</th></tr></thead>
    <tbody>
        @foreach ($rows as $r)
            <tr><td class="truncate font-semibold">{{ $r->title }}</td>
                <td class="px-1.5!"><input form="nomor" name="nomor[{{ $r->base }}][prefix]" value="{{ old("nomor.$r->base.prefix", $r->prefix) }}" class="isian uppercase" maxlength="6" pattern="[A-Z0-9]{1,6}" title="Huruf besar dan angka, paling banyak 6" aria-label="Awalan {{ $r->title }}" required></td>
                <td class="text-abu-600">AWALAN/CABANG/TAHUN/BULAN/URUT</td>
                <td class="px-1.5!"><x-ui.select form="nomor" :label="'Mulai ulang '.$r->title" :name="'nomor['.$r->base.'][yearly]'" width="" :options="[0 => 'Setiap bulan', 1 => 'Setiap tahun']" :value="(int) $r->yearly" /></td>
                <td><x-document.number :color="$r->color" :value="$r->next" /></td></tr>
        @endforeach
    </tbody>
</table></div>
@unless ($all)<a href="{{ route('numbers', ['semua' => 1, 'cabang' => $branch->id]) }}" class="tombol-teks">Tampilkan semua jenis dokumen</a>@endunless
@endsection
