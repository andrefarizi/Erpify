@extends('layouts.app')
@section('title', $row->number ?? 'Draf '.$doc->one)
@php
    $approval = $doc->flow === 'approval';
    $mine = $row->created_by === auth()->id();
    $priced = $lines->isNotEmpty() && isset($lines[0]->unit_price);
    $go = fn ($action) => route('documents.transition', [$type, $row->id, $action]);
@endphp
@section('main')
<x-head :title="$row->number ?? 'Draf '.$doc->one" :back="route('documents.index', $type)" :back-label="$doc->title" :sub="'Dibuat '.$row->author.', '.tanggal($row->doc_date, 'j F Y')">
    <x-slot:badge><x-stamp :status="$row->status" /></x-slot:badge>
    @if ($row->number)<button type="button" onclick="print()" class="tombol-putih"><x-icon name="printer" />Cetak</button>@endif
    @if (in_array($row->status, ['approved', 'posted'], true))@can("$doc->table.void")<button type="button" data-dialog="batal" class="tombol-putih">Batalkan</button>@endcan @endif
    @if ($row->status === 'draft')
        @can("$doc->table.create")
            @unless ($row->number)<form method="post" action="{{ route('documents.destroy', [$type, $row->id]) }}">@csrf @method('delete')<button class="tombol-putih">Hapus draf</button></form>@endunless
            <a href="{{ route('documents.edit', [$type, $row->id]) }}" class="tombol-putih"><x-icon name="pencil" />Ubah</a>
            @if ($approval)<form method="post" action="{{ $go('ajukan') }}">@csrf<button class="tombol-utama">Ajukan</button></form>@endif
        @endcan
        @unless ($approval)@can("$doc->table.approve")<form method="post" action="{{ $go('posting') }}">@csrf<button class="tombol-utama">Posting {{ $doc->one }}</button></form>@endcan @endunless
    @endif
    @if ($row->status === 'submitted' && ! $mine)
        @can("$doc->table.approve")
            <form method="post" action="{{ $go('revisi') }}">@csrf<button class="tombol-putih">Minta revisi</button></form>
            <form method="post" action="{{ $go('tolak') }}">@csrf<button class="tombol-putih">Tolak</button></form>
            <form method="post" action="{{ $go('setujui') }}">@csrf<button class="tombol-utama"><x-icon name="check" />Setujui {{ $doc->one }}</button></form>
        @endcan
    @endif
    @if ($next)@can(config("documents.$next.table").'.create')<a href="{{ route('documents.create', [$next, 'dari' => $row->id]) }}" class="tombol-utama">{{ $next === 'pesanan' ? 'Buat pesanan' : 'Terima barang' }}</a>@endcan @endif
</x-head>

@if ($chain)
    <ol class="kartu tak-cetak flex gap-10 overflow-x-auto px-5 py-4">
        @foreach ($chain as $step => $docs)
            <li class="shrink-0">
                <p class="flex items-center gap-2 font-semibold {{ $step === $type ? 'text-brand-600' : ($docs->isEmpty() ? 'text-abu-500' : '') }}">
                    <span class="grid size-5 place-items-center rounded-full {{ $docs->isEmpty() ? 'border-[1.5px] border-abu-300' : ($step === $type ? 'bg-brand-600 text-white' : 'bg-hijau-50 text-hijau-700') }}">@unless ($docs->isEmpty())<x-icon name="check" class="size-3.5" />@endunless</span>
                    {{ config("documents.$step.title") }}
                </p>
                <div class="mt-1 space-y-1 pl-7">
                    @forelse ($docs as $d)
                        <a href="{{ route('documents.show', [$step, $d->id]) }}" class="block hover:text-brand-600"><x-number :color="config('documents')[$step]['color']" :value="$d->number" /></a>
                    @empty
                        <span class="text-abu-500">Belum dibuat</span>
                    @endforelse
                </div>
            </li>
        @endforeach
    </ol>
@endif

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 xl:grid-cols-[minmax(0,1fr)_300px]">
    <section class="kartu space-y-5 p-5">
        <dl class="grid gap-4 sm:grid-cols-3">
            <div><dt class="text-xs text-abu-600">{{ $doc->party_label }}</dt><dd class="font-semibold">{{ $row->party }}</dd></div>
            @foreach ($doc->fields as $name => [$label, $kind])
                @continue($kind !== 'text' || ! $row->$name || $label === $doc->party_label)
                <div><dt class="text-xs text-abu-600">{{ $label }}</dt><dd class="font-semibold">{{ $row->$name }}</dd></div>
            @endforeach
            <div><dt class="text-xs text-abu-600">Tanggal</dt><dd class="font-semibold">{{ tanggal($row->doc_date, 'j F Y') }}</dd></div>
        </dl>
        <div class="overflow-x-auto"><table class="tabel">
            <thead><tr><th>Barang</th><th class="angka">Jumlah</th><th>Satuan</th>@if ($priced)<th class="angka">Harga</th><th class="angka">Total</th>@endif</tr></thead>
            <tbody>
                @foreach ($lines as $l)
                    <tr><td class="min-w-40"><p class="font-semibold">{{ $l->name }}</p><p class="text-xs text-abu-600">{{ $l->sku }}</p></td>
                        <td class="angka {{ $l->qty < 0 ? 'font-semibold text-merah-700' : '' }}">{{ angka($l->qty) }}</td><td>{{ $l->unit }}</td>
                        @if ($priced)<td class="angka">{{ angka($l->unit_price) }}</td><td class="angka">{{ rupiah($l->qty * $l->unit_price) }}</td>@endif</tr>
                @endforeach
            </tbody>
        </table></div>
        @if (isset($doc->total_label) && $row->total !== null)<p class="flex items-center justify-end gap-6 text-abu-600">{{ $doc->total_label }}<strong class="text-lg text-abu-900">{{ rupiah($row->total) }}</strong></p>@endif
    </section>
    <aside class="tak-cetak space-y-4">
        @if ($row->status === 'void')<x-alert tone="danger" title="Dokumen dibatalkan">{{ $row->void_reason }}</x-alert>@endif
        @if ($row->status === 'submitted' && $mine)<x-alert title="Menunggu persetujuan">Dokumen buatan sendiri diputuskan oleh orang lain.</x-alert>@endif
        @if ($next === 'pesanan')<x-alert title="Langkah berikutnya">Permintaan disetujui. Pilih pemasok, lalu buat pesanan pembelian.</x-alert>@endif
        @if ($next === 'penerimaan')<x-alert title="Langkah berikutnya">Terima barang di gudang saat kiriman tiba.</x-alert>@endif
        <section class="kartu p-5">
            <h2 class="mb-3">Riwayat</h2>
            <ol class="space-y-3">
                @foreach ($history as $h)
                    <li><p class="font-semibold">{{ $h->name ?? 'Sistem' }}</p><p class="text-xs text-abu-600">{{ $loop->first ? 'Membuat dokumen' : 'Status menjadi '.lcfirst($doc->status[$h->status]) }}, {{ tanggal($h->created_at, 'j M Y H.i') }}</p></li>
                @endforeach
            </ol>
        </section>
    </aside>
</div>

<dialog id="batal" class="m-auto w-full max-w-[460px] rounded-2xl p-6">
    <form method="post" action="{{ $go('batalkan') }}" class="space-y-5">
        @csrf
        <div><h2>Batalkan {{ $doc->one }} ini?</h2><p class="mt-2 text-abu-600">{{ $doc->void }} Dokumen tetap tersimpan dengan status Batal.</p></div>
        <x-field label="Alasan pembatalan" name="void_reason" placeholder="Contoh: barang salah kirim" maxlength="500" required />
        <div class="flex justify-end gap-2"><button type="button" class="tombol-putih" onclick="this.closest('dialog').close()">Kembali</button><button class="tombol-merah">Batalkan {{ $doc->one }}</button></div>
    </form>
</dialog>
@endsection
