@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'options' => null, 'hint' => null, 'field' => null, 'bare' => false])
@php
    // Isian dari config/modules membawa label, jenis, dan pilihannya sendiri.
    if ($field) {
        $label = $field->label;
        $options ??= $field->options();
        $type = ['number' => 'number', 'money' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'area' => 'textarea'][$field->kind] ?? 'text';
        $value = $field->isNumber() && $value !== null && $value !== '' ? $value + 0 : $value;
        $attributes = $attributes->merge(array_filter(['required' => $field->required, 'step' => $field->isNumber() ? 'any' : null, 'min' => $field->isNumber() ? '0' : null, 'placeholder' => $field->examples && ! $bare ? 'Contoh: '.($field->isNumber() ? angka($field->examples[0]) : $field->examples[0]) : null], fn ($v) => $v !== null && $v !== false));
    }
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $current = old($key, $value);
@endphp
<label class="relative block">
    <span class="{{ $bare ? 'sr-only' : 'mb-1 block text-xs font-semibold' }}">{{ $label }}</span>
    @if ($options !== null)
        <select name="{{ $name }}" @error($key) aria-invalid="true" @enderror {{ $attributes->except(['placeholder', 'step', 'min'])->class('isian') }}>
            <option value="">Pilih {{ lcfirst($label) }}</option>
            @foreach ($options as $id => $text)
                <option value="{{ $id }}" @selected((string) $current === (string) $id)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" rows="3" @error($key) aria-invalid="true" @enderror {{ $attributes->class('isian h-auto py-2') }}>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" @if ($type !== 'password') value="{{ $current }}" @endif @error($key) aria-invalid="true" @enderror {{ $attributes->class('isian') }}>
    @endif
    @error($key)
        <span class="mt-1 block text-[11px]/4 text-merah-700">{{ $message }}</span>
    @elseif ($hint)
        <span class="mt-1 block text-[11px]/4 text-abu-500">{{ $hint }}</span>
    @enderror
</label>
