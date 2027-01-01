@extends('layouts.base')
@section('title', 'Cetak '.$row->number)
@section('body')
<div class="min-h-screen bg-abu-100">
    <header class="tak-cetak flex h-15 items-center gap-3 border-b border-abu-200 bg-white px-8">
        <a href="{{ route('documents.show', [$doc->type, $row->id]) }}" class="grid size-10 place-items-center rounded-[10px] hover:bg-abu-50" aria-label="Kembali"><x-ui.icon name="arrow-left" /></a>
        <h1 class="min-w-0 flex-1 truncate text-[15px]/5! font-semibold! tracking-normal!">Pratinjau cetak {{ $row->number }}</h1>
        <x-ui.select label="Jumlah rangkap" width="hidden w-[200px] sm:block" data-copies :options="[1 => '1 rangkap, A4', 2 => '2 rangkap, A4', 3 => '3 rangkap, A4']" :value="3" />
        <button type="button" data-print class="tombol-putih"><x-ui.icon name="download" />Unduh PDF</button>
        <button type="button" data-print class="tombol-utama"><x-ui.icon name="printer" />Cetak</button>
    </header>
    <main class="overflow-x-auto px-4 py-10">
        <article data-paper class="kertas mx-auto min-h-[1000px] w-[794px] border border-abu-200 bg-white p-12">
            <div class="flex items-center gap-4 border-b-2 border-abu-900 pb-7"><x-ui.company-logo class="h-10" /><div><p class="text-[17px]/6 font-semibold">{{ $company->name }}</p><p class="text-xs/[18px] text-abu-600">{{ implode(', ', array_filter([json_decode($branch->data)->alamat ?? null, $branch->name, json_decode($branch->data)->telepon ?? null])) }}</p></div></div>
            <div class="my-7 flex items-center justify-between gap-6"><h2 class="text-[26px]/[34px]! font-bold!">{{ $doc->title }}</h2><x-document.number :color="$doc->color" :value="$row->number" /></div>
            <x-document.body paper :doc="$doc" :values="$values" :lines="$lines" :totals="$totals" />
            <div class="mt-7 grid grid-cols-3 gap-8 text-xs/[18px] text-abu-600">@foreach (['Dibuat oleh', 'Disetujui oleh', 'Diterima oleh'] as $who)<div class="h-[83px] border-b border-abu-300">{{ $who }}</div>@endforeach</div>
        </article>
    </main>
</div>
@endsection
