@extends('layouts.app')
@section('title', 'Kartu stok '.$product->name)
@section('main')
<x-ui.head :title="$product->name" :back="route('stock')" back-label="Stok" :sub="$product->sku" />
<nav class="flex gap-2 overflow-x-auto" aria-label="Gudang">@foreach ($warehouses as $id => $w)<a href="{{ route('stock.card', [$product->id, 'gudang' => $id]) }}" @if ($id === $warehouse) aria-current="true" @endif class="flex h-8 items-center rounded-full px-3 text-xs font-semibold whitespace-nowrap {{ $id === $warehouse ? 'bg-brand-600 text-white' : 'border border-abu-300 bg-white' }}">{{ $w }}</a>@endforeach</nav>
<div class="grid gap-4 sm:grid-cols-3">
    @foreach ([['Stok saat ini', angka($balance->qty ?? 0)], ['Harga pokok rata-rata', rupiah(($balance->qty ?? 0) > 0 ? $balance->value / $balance->qty : 0)], ['Nilai', rupiah($balance->value ?? 0)]] as [$l, $v])<div class="kartu px-5 py-4"><p class="text-xs text-abu-600">{{ $l }}</p><p class="mt-1 text-2xl font-bold tracking-tight">{{ $v }}</p></div>@endforeach
</div>
<div class="kartu overflow-x-auto p-2">
    @if ($rows->isEmpty())<x-ui.empty title="Belum ada pergerakan">Barang yang masuk atau keluar dari gudang ini akan tercatat di sini.</x-ui.empty>@else
    <table class="tabel"><thead><tr><th>Tanggal</th><th>Dokumen</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Sisa</th><th class="angka">Nilai</th></tr></thead><tbody>
        @foreach ($rows as $r)
            @php($s = $sources["$r->source_type:$r->source_id"])
            <tr><td class="whitespace-nowrap">{{ tanggal($r->moved_on) }}</td><td><a href="{{ route('documents.show', [$s['type'], $s['id']]) }}" class="hover:text-brand-600"><x-document.number :color="App\Support\Modules::documents()[$s['type']]->color" :value="$s['number']" /></a></td>
                <td class="angka font-semibold text-hijau-700">{{ $r->qty > 0 ? angka($r->qty) : '' }}</td><td class="angka font-semibold text-merah-700">{{ $r->qty < 0 ? angka(-$r->qty) : '' }}</td><td class="angka">{{ angka($r->balance) }}</td><td class="angka text-abu-600">{{ rupiah($r->value) }}</td></tr>
        @endforeach
    </tbody></table>@endif
</div>
{{ $rows->links('components.ui.pages') }}
@endsection
