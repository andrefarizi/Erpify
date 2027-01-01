<tr>
    @foreach ($columns as $c)
        @php($value = $line[$c->key] ?? null)
        <td @class(['angka' => $c->right, 'px-1.5!' => ! $c->fixed])>
            @if (! $c->fixed && $c->field)
                <x-ui.field bare :field="$c->field" name="lines[{{ $i }}][{{ $c->key }}]" :value="$value" :options="$options[$c->key] ?? null" :data-key="$c->key" :data-value="$c->key === 'satuan' ? $value : null" />
            @elseif ($c->stamp)
                <x-ui.stamp :label="$value ?? 'Belum'" /><input type="hidden" name="lines[{{ $i }}][{{ $c->key }}]" value="{{ $value ?? 'Belum' }}">
            @elseif (isset($doc->formulas()[$c->key]) || $locked || ($products && $c->key !== 'nilai'))
                <span data-show="{{ $c->key }}" class="block truncate {{ $locked && $c->key === 'barang' ? 'font-semibold' : '' }}">{{ $value === null ? '-' : ($c->field?->kind === 'money' ? angka($value) : ($c->field?->isNumber() && is_numeric($value) ? $c->field->show($value) : $value)) }}</span>
                @if ($locked && $c->key === 'barang')<span class="block text-xs/[18px] text-abu-600">{{ $line['sku'] ?? '' }}</span>@endif
            @else
                <x-ui.field bare :plain="$c->right || $c->fixed" :field="$c->field" name="lines[{{ $i }}][{{ $c->key }}]" :value="$value" :options="$options[$c->key] ?? null" :data-key="$c->key" :required="false" placeholder="-" />
            @endif
        </td>
    @endforeach
    <td class="py-0!">
        @foreach (['po_line_id', 'requisition_line_id'] as $key)@isset($line[$key])<input type="hidden" name="lines[{{ $i }}][{{ $key }}]" value="{{ $line[$key] }}">@endisset @endforeach
        <button type="button" data-remove class="grid size-10 place-items-center rounded-[10px] text-abu-600 hover:bg-abu-100" aria-label="Hapus baris"><x-ui.icon name="trash" /></button>
    </td>
</tr>
