{{-- Tabel dengan lebar kolom tetap. $href menerima satu baris dan mengembalikan alamat rinciannya. --}}
@props(['columns', 'rows', 'color' => null, 'href' => null, 'tall' => false])
<div class="overflow-x-auto">
    <table class="tabel table-fixed" style="min-width: {{ array_sum(array_map(fn ($c) => $c->width ?: 180, $columns)) }}px">
        <colgroup>@foreach ($columns as $c)<col @if ($c->width) style="width: {{ $c->width }}px" @endif>@endforeach</colgroup>
        <thead><tr>@foreach ($columns as $c)<th @class(['angka' => $c->right, 'h-10!' => $tall])>{{ $c->label }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr @class(['relative hover:bg-abu-50' => $href])>
                    @foreach ($columns as $c)
                        <td @class(['angka' => $c->right])>@if ($loop->first && $href)<a href="{{ $href($row) }}" class="after:absolute after:inset-0">@endif<x-ui.cell :column="$c" :row="$row" :color="$color" />@if ($loop->first && $href)</a>@endif</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
