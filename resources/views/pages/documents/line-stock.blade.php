<tr>
    <td>
        <select name="lines[{{ $i }}][product_id]" data-product class="isian" aria-label="Barang" required>
            <option value="">Pilih barang</option>
            @foreach ($products as $p)<option value="{{ $p['id'] }}" @selected(($line->product_id ?? null) == $p['id'])>{{ $p['name'] }} ({{ $p['sku'] }})</option>@endforeach
        </select>
        @if ($doc->type === 'pesanan')<input type="hidden" name="lines[{{ $i }}][requisition_line_id]" value="{{ $line->requisition_line_id ?? '' }}">@endif
    </td>
    <td><input type="number" step="any" @if (! $adjust) min="0" @endif name="lines[{{ $i }}][qty]" data-key="qty" value="{{ isset($line->qty) ? $line->qty + 0 : '' }}" class="isian" aria-label="Jumlah" required></td>
    <td>
        @if (in_array('unit_id', $doc->config['line'], true))
            <select name="lines[{{ $i }}][unit_id]" data-unit data-value="{{ $line->unit_id ?? '' }}" class="isian" aria-label="Satuan" required></select>
        @else
            <span data-base class="text-abu-600"></span>
        @endif
    </td>
    @if ($priced)
        <td><input type="number" step="any" min="0" name="lines[{{ $i }}][unit_price]" data-key="unit_price" value="{{ isset($line->unit_price) ? $line->unit_price + 0 : '' }}" class="isian" aria-label="Harga satuan" required></td>
        <td class="angka" data-amount></td>
    @endif
    @if ($adjust)<td><input type="number" step="any" min="0" name="lines[{{ $i }}][value]" data-cost value="{{ isset($line->value) ? $line->value + 0 : '' }}" class="isian" aria-label="Nilai total"></td>@endif
    <td><button type="button" data-remove class="tombol-teks px-2 text-abu-600" aria-label="Hapus baris"><x-ui.icon name="trash" /></button></td>
</tr>
