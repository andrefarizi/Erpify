<tr>
    <td><p class="font-semibold">{{ $line->name }}</p><p class="text-xs text-abu-600">{{ $line->sku }}</p><input type="hidden" name="lines[{{ $i }}][po_line_id]" value="{{ $line->po_line_id }}"></td>
    <td class="angka">{{ angka($line->ordered) }}</td><td class="angka">{{ angka($line->left ?? $line->qty) }}</td>
    <td><input type="number" step="any" min="0" name="lines[{{ $i }}][qty]" value="{{ $line->qty + 0 }}" class="isian" aria-label="Jumlah diterima {{ $line->name }}"></td>
    <td>{{ $line->unit }}</td>
</tr>
