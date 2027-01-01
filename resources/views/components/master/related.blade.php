{{-- Tabel kecil di halaman rincian. Isi sel: tulisan utama, lalu keterangan. Nomor dokumen dan status dikenali dari bentuknya. --}}
@props(['related', 'rows'])
@if (! $rows)
    <p class="rounded-[10px] bg-abu-50 px-3 py-6 text-center text-abu-600">Belum ada data.</p>
@else
    <div class="overflow-x-auto"><table class="tabel min-w-[720px] table-fixed">
        <colgroup>@foreach ($related['widths'] as $w)<col @if ($w) style="width: {{ $w }}px" @endif>@endforeach</colgroup>
        <thead><tr>@foreach ($related['cols'] as $c)<th @class(['angka' => str_ends_with($c, '>')])>{{ rtrim($c, '>') }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($related['cols'] as $i => $c)
                        @php([$text, $sub] = ($row[$i] ?? []) + ['-', null])
                        <td @class(['angka' => str_ends_with($c, '>'), 'font-semibold' => $i === 0 || ($i === 1 && preg_match('#^[A-Z]+/[A-Z]+/\d{4}/#', $row[0][0] ?? ''))])>
                            @if (preg_match('#^([A-Z]+)/[A-Z]+/\d{4}/\d\d/#', $text, $m))
                                <x-document.number :color="collect(App\Support\Modules::documents())->first(fn ($d) => $d->config['prefix'] === $m[1])?->color ?? 'bg-abu-300'" :value="$text" />
                            @elseif (in_array($c, ['Status', 'Tahap'], true) && $text !== '-')<x-ui.stamp :label="$text" />
                            @elseif (preg_match('/^\d+%$/', $text) && ! str_ends_with($c, '>'))<x-ui.meter :value="$text" />
                            @else<span class="block truncate">{{ $text }}</span>@if ($sub)<span class="block truncate text-xs/[18px] font-normal text-abu-600">{{ $sub }}</span>@endif @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table></div>
@endif
