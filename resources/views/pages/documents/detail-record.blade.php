@php($sum = isset($doc->config['total']) && preg_match('/[*+-]/', $doc->config['total'])) {{-- kolom total hanya perlu bila dihitung dari kolom lain --}}
<dl class="grid gap-4 sm:grid-cols-3">
    @foreach ($doc->fields as $name => $f)<div><dt class="text-xs text-abu-600">{{ $f->label }}</dt><dd class="font-semibold">{{ $f->show($data[$name] ?? null) }}</dd></div>@endforeach
    <div><dt class="text-xs text-abu-600">Tanggal</dt><dd class="font-semibold">{{ tanggal($row->doc_date, 'j F Y') }}</dd></div>
</dl>
<div class="overflow-x-auto"><table class="tabel">
    <thead><tr>@foreach ($doc->columns as $f)<th @class(['angka' => $f->isNumber()])>{{ $f->label }}</th>@endforeach @if ($sum)<th class="angka">Total</th>@endif</tr></thead>
    <tbody>
        @foreach ($lines as $l)<tr>@foreach ($doc->columns as $name => $f)<td @class(['angka' => $f->isNumber(), 'font-semibold' => $loop->first])>{{ $f->show($l[$name] ?? null) }}</td>@endforeach @if ($sum)<td class="angka">{{ rupiah($doc->lineAmount($l)) }}</td>@endif</tr>@endforeach
    </tbody>
</table></div>
@if ($row->total !== null)<p class="flex items-center justify-end gap-6 text-abu-600">Total<strong class="text-lg text-abu-900">{{ rupiah($row->total) }}</strong></p>@endif
