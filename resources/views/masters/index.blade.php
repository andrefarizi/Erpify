@extends('layouts.app')
@section('title', $master['title'])
@section('main')
<x-head :title="$master['title']" :sub="$master['about']">@can('master_data.manage')<a href="{{ route('masters.create', $type) }}" class="tombol-utama"><x-icon name="plus" />Tambah {{ $master['one'] }}</a>@endcan</x-head>
<form class="flex max-w-sm gap-2"><input type="search" name="q" value="{{ request('q') }}" class="isian" placeholder="Cari nama atau kode" aria-label="Cari"><button class="tombol-putih"><x-icon name="search" />Cari</button></form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())
        <x-empty :title="request('q') ? 'Tidak ada yang cocok' : 'Belum ada '.$master['one']">{{ request('q') ? 'Coba kata kunci lain.' : 'Data yang Anda tambahkan akan muncul di sini.' }}</x-empty>
    @else
        <table class="tabel"><thead><tr>@foreach ($master['fields'] as $f)<th @class(['angka' => $f[1] === 'number'])>{{ $f[0] }}</th>@endforeach<th></th></tr></thead><tbody>
            @foreach ($rows as $r)
                <tr class="hover:bg-abu-50">
                    @foreach ($master['fields'] as $name => $f)
                        <td @class(['font-semibold' => $name === 'name', 'angka' => $f[1] === 'number'])>{{ match ($f[1]) { 'checkbox' => $r->$name ? 'Aktif' : 'Nonaktif', 'number' => angka($r->$name), 'select' => $f[3][$r->$name], default => $r->$name ?? '-' } }}</td>
                    @endforeach
                    <td class="angka">@can('master_data.manage')<a href="{{ route('masters.edit', [$type, $r->id]) }}" class="font-semibold text-brand-600">Ubah</a>@endcan</td>
                </tr>
            @endforeach
        </tbody></table>
    @endif
</div>
{{ $rows->links('components.pages') }}
@endsection
