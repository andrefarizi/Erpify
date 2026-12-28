@extends('layouts.app')
@section('title', 'Cari')
@section('main')
<x-ui.head title="Cari" sub="Nomor dokumen, nama, atau kode di semua modul." />
<form class="flex max-w-lg gap-2" role="search"><input type="search" name="q" value="{{ $q }}" class="isian" placeholder="Contoh: PO/MDN atau Kopi" aria-label="Kata kunci" autofocus><button class="tombol-utama"><x-ui.icon name="search" />Cari</button></form>
@if ($q !== '' && $documents->isEmpty() && $masters->isEmpty())
    <div class="kartu"><x-ui.empty :title="mb_strlen($q) < 2 ? 'Ketik minimal 2 huruf' : 'Tidak ada yang cocok'">Coba nomor dokumen, nama pelanggan, atau kode barang.</x-ui.empty></div>
@endif
@if ($documents->isNotEmpty())
    <section class="kartu overflow-x-auto p-2"><h2 class="px-3 pt-3 pb-2">Dokumen</h2><table class="tabel"><thead><tr><th>Nomor</th><th>Jenis</th><th>Untuk</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
        @foreach ($documents as $d)
            @php($doc = App\Support\Modules::documents()[$d->type])
            <tr class="hover:bg-abu-50"><td><a href="{{ route('documents.show', [$d->type, $d->id]) }}" class="hover:text-brand-600"><x-document.number :color="$doc->color" :value="$d->number" /></a></td><td>{{ $doc->title }}</td><td class="font-semibold">{{ $d->party }}</td><td class="whitespace-nowrap">{{ tanggal($d->doc_date) }}</td><td><x-ui.stamp :status="$d->status" :label="$doc->labels[$d->status]" /></td></tr>
        @endforeach
    </tbody></table></section>
@endif
@if ($masters->isNotEmpty())
    <section class="kartu overflow-x-auto p-2"><h2 class="px-3 pt-3 pb-2">Data induk</h2><table class="tabel"><thead><tr><th>Nama</th><th>Kode</th><th>Jenis</th></tr></thead><tbody>
        @foreach ($masters as $m)<tr class="hover:bg-abu-50"><td><a href="{{ route('masters.index', [$m->type, 'q' => $m->code]) }}" class="font-semibold hover:text-brand-600">{{ $m->name }}</a></td><td>{{ $m->code }}</td><td>{{ App\Support\Modules::masters()[$m->type]->title }}</td></tr>@endforeach
    </tbody></table></section>
@endif
@endsection
