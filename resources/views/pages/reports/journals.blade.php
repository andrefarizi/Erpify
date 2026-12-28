@extends('layouts.app')
@section('title', 'Jurnal')
@section('main')
<x-ui.head title="Jurnal umum" sub="Dibuat otomatis dari dokumen yang diposting atau dibatalkan." />
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())<x-ui.empty title="Belum ada jurnal">Jurnal muncul setelah ada penerimaan atau penyesuaian yang diposting.</x-ui.empty>@else
    <table class="tabel"><thead><tr><th>Nomor</th><th>Keterangan</th><th>Tanggal</th><th class="angka">Nilai</th></tr></thead><tbody>
        @foreach ($rows as $r)<tr class="hover:bg-abu-50"><td><a href="{{ route('journals.show', $r->id) }}" class="hover:text-brand-600"><x-document.number color="bg-modul-keuangan" :value="$r->number" /></a></td><td class="font-semibold">{{ $r->description }}</td><td class="whitespace-nowrap">{{ tanggal($r->entry_date) }}</td><td class="angka">{{ rupiah($r->total) }}</td></tr>@endforeach
    </tbody></table>@endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
