@extends('layouts.app')
@section('title', $master->title)
@php($columns = array_filter($master->fields, fn ($f) => $f->kind !== 'area'))
@section('main')
<x-ui.head :title="$master->title" :sub="$master->about">@can($master->ability('manage'))<a href="{{ route('masters.create', $master->type) }}" class="tombol-utama"><x-ui.icon name="plus" />Tambah {{ $master->one }}</a>@endcan</x-ui.head>
<form class="flex max-w-sm gap-2"><input type="search" name="q" value="{{ request('q') }}" class="isian" placeholder="Cari nama atau kode" aria-label="Cari"><button class="tombol-putih"><x-ui.icon name="search" />Cari</button></form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())
        <x-ui.empty :title="request('q') ? 'Tidak ada yang cocok' : 'Belum ada '.$master->one">{{ request('q') ? 'Coba kata kunci lain.' : 'Data yang Anda tambahkan akan muncul di sini.' }}</x-ui.empty>
    @else
        <table class="tabel"><thead><tr>@foreach ($columns as $f)<th @class(['angka' => $f->isNumber()])>{{ $f->label }}</th>@endforeach<th></th></tr></thead><tbody>
            @foreach ($rows as $r)
                <tr class="hover:bg-abu-50">
                    @foreach ($columns as $name => $f)<td @class(['font-semibold' => $name === 'name', 'angka' => $f->isNumber()])>{{ $f->show($r->$name ?? null) }}</td>@endforeach
                    <td class="angka">@can($master->ability('manage'))<a href="{{ route('masters.edit', [$master->type, $r->id]) }}" class="font-semibold text-brand-600">Ubah</a>@endcan</td>
                </tr>
            @endforeach
        </tbody></table>
    @endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
