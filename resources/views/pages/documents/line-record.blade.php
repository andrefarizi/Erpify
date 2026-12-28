<tr>
    @foreach ($doc->columns as $name => $f)<td><x-ui.field bare :field="$f" name="lines[{{ $i }}][{{ $name }}]" :value="$line[$name] ?? null" :options="$options[$name]" :data-key="$name" /></td>@endforeach
    @if ($sum)<td class="angka" data-amount></td>@endif
    <td><button type="button" data-remove class="tombol-teks px-2 text-abu-600" aria-label="Hapus baris"><x-ui.icon name="trash" /></button></td>
</tr>
