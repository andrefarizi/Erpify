{{-- Menampilkan App\Support\Table --}}
@props(['table', 'header' => true])
<div class="overflow-x-auto">
    <table class="tabel table-fixed {{ $table->height < 50 ? 'baris-rapat' : '' }}" style="min-width: {{ array_sum(array_map(fn ($w) => $w ?: (count($table->columns) < 3 ? 140 : 180), $table->columns)) }}px">
        <colgroup>@foreach ($table->columns as $width)<col @if ($width) style="width: {{ $width }}px" @endif>@endforeach</colgroup>
        @if ($header)<thead><tr>@foreach ($table->columns as $label => $width)<th @class(['angka' => str_ends_with($label, '>')])>{{ rtrim($label, '>') }}</th>@endforeach</tr></thead>@endif
        @php($right = array_map(fn ($l) => str_ends_with($l, '>'), array_keys($table->columns)))
        <tbody>
            @foreach ($table->rows as $row)
                <tr @class(['relative hover:bg-abu-50' => $row['href'], 'bg-abu-50 font-semibold' => $row['kind'] === 'sub', 'jumlah' => $row['kind'] === 'total'])>
                    @foreach ($row['cells'] as $i => $cell)
                        <td @class(['angka' => $right[$i]])>@if ($i === 0 && $row['href'])<a href="{{ $row['href'] }}" class="after:absolute after:inset-0">@endif<x-ui.value :cell="$cell" />@if ($i === 0 && $row['href'])</a>@endif</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
