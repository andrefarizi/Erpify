@extends('layouts.app')
@section('title', $entry->number)
@section('main')
<x-ui.head :title="$entry->number" :back="route('journals')" back-label="Jurnal umum" :sub="$entry->description.', '.tanggal($entry->entry_date, 'j F Y')">@if ($source)<a href="{{ route('documents.show', [$source['type'], $source['id']]) }}" class="tombol-putih">Buka {{ $source['number'] }}</a>@endif</x-ui.head>
<div class="kartu overflow-x-auto p-2"><table class="tabel"><thead><tr><th>Akun</th><th class="angka">Debit</th><th class="angka">Kredit</th></tr></thead>
    <tbody>@foreach ($lines as $l)<tr><td><span class="font-semibold">{{ $l->name }}</span> <span class="text-abu-600">{{ $l->code }}</span></td><td class="angka">{{ $l->debit > 0 ? rupiah($l->debit) : '' }}</td><td class="angka">{{ $l->credit > 0 ? rupiah($l->credit) : '' }}</td></tr>@endforeach</tbody>
    <tfoot><tr><td>Total</td><td class="angka">{{ rupiah($lines->sum('debit')) }}</td><td class="angka">{{ rupiah($lines->sum('credit')) }}</td></tr></tfoot></table></div>
@endsection
