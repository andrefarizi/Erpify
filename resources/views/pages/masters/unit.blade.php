@php($base = lcfirst($values['satuan_dasar'] ?? 'pcs'))
<tr>
    <td class="px-1.5!"><x-ui.field bare label="Satuan" name="units[{{ $i }}][satuan]" :value="$u['satuan'] ?? null" :options="$units" /></td>
    <td class="px-1.5!"><x-ui.field bare label="Isi" name="units[{{ $i }}][isi]" :value="isset($u['isi']) ? angka($u['isi']).' '.$base : null" data-number="number" data-unit="{{ $base }}" inputmode="decimal" /></td>
    <td class="text-abu-600" data-example>{{ isset($u['satuan'], $u['isi']) ? '1 '.lcfirst($u['satuan']).' = '.angka($u['isi']).' '.$base : '' }}</td>
    <td class="py-0!"><button type="button" data-remove class="grid size-10 place-items-center rounded-[10px] text-abu-600 hover:bg-abu-100" aria-label="Hapus satuan"><x-ui.icon name="trash" /></button></td>
</tr>
