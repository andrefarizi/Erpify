@php($priced = $lines->isNotEmpty() && isset($lines[0]->unit_price))
<dl class="grid gap-4 sm:grid-cols-3">
    <div><dt class="text-xs text-abu-600">{{ $doc->partyLabel }}</dt><dd class="font-semibold">{{ $row->party }}</dd></div>
    @foreach ($doc->fields as $name => $f)
        @continue($f->kind === 'id' || ! $row->$name || $f->label === $doc->partyLabel)
        <div><dt class="text-xs text-abu-600">{{ $f->label }}</dt><dd class="font-semibold">{{ $row->$name }}</dd></div>
    @endforeach
    <div><dt class="text-xs text-abu-600">Tanggal</dt><dd class="font-semibold">{{ tanggal($row->doc_date, 'j F Y') }}</dd></div>
</dl>
<div class="overflow-x-auto"><table class="tabel">
    <thead><tr><th>Barang</th><th class="angka">Jumlah</th><th>Satuan</th>@if ($priced)<th class="angka">Harga</th><th class="angka">Total</th>@endif</tr></thead>
    <tbody>
        @foreach ($lines as $l)
            <tr><td><p class="font-semibold">{{ $l->name }}</p><p class="text-xs text-abu-600">{{ $l->sku }}</p></td>
                <td class="angka {{ $l->qty < 0 ? 'font-semibold text-merah-700' : '' }}">{{ angka($l->qty) }}</td><td>{{ $l->unit }}</td>
                @if ($priced)<td class="angka">{{ angka($l->unit_price) }}</td><td class="angka">{{ rupiah($l->qty * $l->unit_price) }}</td>@endif</tr>
        @endforeach
    </tbody>
</table></div>
@if ($doc->totalLabel && $row->total !== null)<p class="flex items-center justify-end gap-6 text-abu-600">{{ $doc->totalLabel }}<strong class="text-lg text-abu-900">{{ rupiah($row->total) }}</strong></p>@endif
