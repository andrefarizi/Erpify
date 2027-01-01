@extends('layouts.app')
@section('title', 'Tutup buku')
@php($month = $closing->from->translatedFormat('F'))
@php($marks = ['done' => ['check', 'bg-hijau-50 text-hijau-700'], 'problem' => ['x', 'bg-merah-50 text-merah-700'], 'waiting' => ['clock', 'bg-kuning-50 text-kuning-700'], 'locked' => ['minus', 'bg-abu-100 text-abu-600']])
@section('main')
<x-ui.head :title="'Tutup buku '.$closing->from->translatedFormat('F Y')" :back="route('reports')" back-label="Laporan" :sub="'Setelah ditutup, tidak ada dokumen bertanggal '.$month.' yang bisa diubah'">
    <button type="button" data-dialog="tutup" class="tombol-utama"><x-ui.icon name="lock" />Tutup buku</button>
</x-ui.head>
@if ($left)
    <x-ui.alert tone="warning" title="{{ [1 => 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan'][$left] ?? $left }} hal masih perlu dibereskan">Buku baru bisa ditutup setelah semua langkah selesai.</x-ui.alert>
@else
    <x-ui.alert tone="success" title="Semua langkah sudah selesai">Buku {{ $month }} siap ditutup.</x-ui.alert>
@endif
<ol class="kartu px-5 pt-[7px] pb-3">
    @foreach ($steps as $s)
        <li class="flex min-h-[69px] flex-wrap items-center gap-3 border-b border-abu-200 py-3">
            <span class="grid size-7 shrink-0 place-items-center rounded-full {{ $marks[$s['state']][1] }}"><x-ui.icon :name="$marks[$s['state']][0]" class="size-4" /></span>
            <span class="min-w-0 flex-1 basis-[200px]"><span class="block font-semibold">{{ $s['title'] }}</span><span class="mt-0.5 block text-xs/[18px] text-abu-600">{{ $s['note'] }}</span></span>
            @if ($s['button'])@if ($s['link'])<a href="{{ $s['link'] }}" class="tombol-putih">{{ $s['button'] }}</a>@else<button type="button" data-dialog="{{ $s['dialog'] }}" class="tombol-putih">{{ $s['button'] }}</button>@endif @endif
        </li>
    @endforeach
</ol>
<x-ui.dialog id="penyusutan" title="Hitung penyusutan" :action="route('closing.depreciate')" button="Buat jurnal" :danger="false">Penyusutan garis lurus untuk semua aset aktif dijurnal sekaligus, dan nilai buku tiap aset ikut turun.</x-ui.dialog>
<x-ui.dialog id="tutup" :title="'Tutup buku '.$month.'?'" :action="route('closing')" button="Tutup buku" :danger="false">Laba bulan ini dipindah ke Laba ditahan. Dokumen bertanggal {{ $month }} tidak bisa dibuat, diubah, atau dibatalkan lagi.</x-ui.dialog>
@endsection
