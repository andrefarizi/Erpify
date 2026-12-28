@extends('layouts.app')
@section('title', $doc->title)
@section('main')
<x-head :title="$doc->title" :sub="$doc->about">
    @can("$doc->table.create")<a href="{{ route('documents.create', $type) }}" class="tombol-utama"><x-icon name="plus" />Buat {{ $doc->one }}</a>@endcan
</x-head>
<nav class="flex gap-5 overflow-x-auto border-b border-abu-200" aria-label="Saring status">
    @foreach (['' => 'Semua'] + $doc->status as $key => $label)
        @php($n = $key === '' ? $counts->sum() : ($counts[$key] ?? 0))
        @continue($key !== '' && ! $n && request('status') !== $key)
        @php($on = (string) request('status') === (string) $key)
        <a href="{{ route('documents.index', [$type, 'status' => $key ?: null, 'q' => request('q')]) }}" @if ($on) aria-current="true" @endif class="flex h-11 items-center border-b-2 px-1 whitespace-nowrap {{ $on ? 'border-brand-600 font-semibold text-brand-600' : 'border-transparent text-abu-600' }}">{{ $label }} {{ $n }}</a>
    @endforeach
</nav>
<form class="flex max-w-sm gap-2">
    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input type="search" name="q" value="{{ request('q') }}" class="isian" placeholder="Cari nomor atau {{ lcfirst($doc->party_label) }}" aria-label="Cari">
    <button class="tombol-putih"><x-icon name="search" />Cari</button>
</form>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())
        <x-empty :title="request()->hasAny(['q', 'status']) ? 'Tidak ada yang cocok' : 'Belum ada '.$doc->one">{{ request()->hasAny(['q', 'status']) ? 'Coba kata kunci atau status lain.' : 'Dokumen yang Anda buat akan muncul di sini.' }}</x-empty>
    @else
        <table class="tabel">
            <thead><tr><th>Nomor</th><th>{{ $doc->party_label }}</th><th>Tanggal</th>@isset($doc->total_label)<th class="angka">Nilai</th>@endisset<th>Status</th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr class="hover:bg-abu-50">
                        <td><a href="{{ route('documents.show', [$type, $r->id]) }}" class="hover:text-brand-600"><x-number :color="$doc->color" :value="$r->number" /></a></td>
                        <td class="font-semibold">{{ $r->party }}</td><td class="whitespace-nowrap">{{ tanggal($r->doc_date) }}</td>
                        @isset($doc->total_label)<td class="angka">{{ $r->total === null ? '-' : rupiah($r->total) }}</td>@endisset
                        <td><x-stamp :status="$r->status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $rows->links('components.pages') }}
@endsection
