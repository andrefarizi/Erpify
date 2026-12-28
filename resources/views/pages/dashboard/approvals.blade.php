@extends('layouts.app')
@section('title', 'Persetujuan')
@section('main')
<x-ui.head title="Persetujuan" sub="Dokumen dari semua modul yang menunggu keputusan Anda. Yang paling lama ada di atas." />
<div class="kartu overflow-x-auto p-2">
    @if ($waiting->isEmpty())
        <x-ui.empty title="Semua sudah diputuskan">Dokumen baru yang butuh keputusan Anda akan muncul di sini.</x-ui.empty>
    @else
        <table class="tabel"><thead><tr><th>Dokumen</th><th>Untuk</th><th>Diajukan</th><th class="angka">Nilai</th><th></th></tr></thead><tbody>
            @foreach ($waiting as $d)
                @php($doc = App\Support\Modules::documents()[$d->type])
                <tr class="hover:bg-abu-50"><td><p class="font-semibold">{{ $doc->title }}</p><x-document.number :color="$doc->color" :value="$d->number" class="text-xs" /></td><td class="font-semibold">{{ $d->party }}</td>
                    <td><p>{{ $d->author }}</p><p class="text-xs text-abu-600">{{ tanggal($d->created_at, 'j M, H.i') }}</p></td><td class="angka">{{ $d->total === null ? '-' : rupiah($d->total) }}</td>
                    <td class="angka"><a href="{{ route('documents.show', [$d->type, $d->id]) }}" class="tombol-putih">Periksa</a></td></tr>
            @endforeach
        </tbody></table>
    @endif
</div>
@endsection
