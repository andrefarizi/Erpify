@props(['label', 'name', 'type' => 'text', 'value' => null, 'options' => null, 'hint' => null])
@php($key = str_replace(['[', ']'], ['.', ''], $name))
<label class="block">
    <span class="mb-1 block text-xs font-semibold">{{ $label }}</span>
    @if ($options !== null)
        <select name="{{ $name }}" class="isian" @error($key) aria-invalid="true" @enderror {{ $attributes }}>
            <option value="">Pilih {{ lcfirst($label) }}</option>
            @foreach ($options as $id => $text)
                <option value="{{ $id }}" @selected((string) old($key, $value) === (string) $id)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" name="{{ $name }}" class="isian" @if ($type !== 'password') value="{{ old($key, $value) }}" @endif @error($key) aria-invalid="true" @enderror {{ $attributes }}>
    @endif
    @error($key)
        <span class="mt-1 block text-[11px]/4 text-merah-700">{{ $message }}</span>
    @elseif ($hint)
        <span class="mt-1 block text-[11px]/4 text-abu-500">{{ $hint }}</span>
    @enderror
</label>
