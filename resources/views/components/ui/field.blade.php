{{-- Satu isian formulir. $field berasal dari config/modules, atau pakai label, type, dan options sendiri. --}}
@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'options' => null, 'hint' => null, 'field' => null, 'bare' => false, 'plain' => false, 'icon' => null])
@php
    if ($field) {
        $label = $field->label;
        $options ??= $field->options();
        $type = match (true) {
            $field->kind === 'doc' => 'doc', $field->isNumber() => 'number', $field->kind === 'date' => 'date', $field->kind === 'datetime' => 'datetime-local', $field->kind === 'area' => 'textarea', default => 'text',
        };
        $attributes = $attributes->merge(['required' => $field->required]);
    }
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $current = old($key, $value);
    // Angka ditampilkan seperti Rp29.500 atau 800 pcs, lalu dibersihkan lagi di server.
    if ($type === 'number' && $field && is_numeric($current)) {
        $current = $bare && $field->kind === 'money' ? angka($current) : $field->show($current);
    }
    $placeholder = $attributes->get('placeholder', $field?->example ? 'Contoh: '.$field->example : null);
    $class = $plain ? 'w-full bg-transparent text-right focus:outline-none' : 'isian';
    $side = 'pointer-events-none absolute right-3 size-[18px] text-abu-600 '.($bare ? 'top-[11px]' : 'top-[33px]');
@endphp
<label class="relative block">
    <span class="{{ $bare ? 'sr-only' : 'mb-1 block text-xs/[18px] font-semibold' }}">{{ $label }}</span>
    @if ($type === 'doc')
        <input name="{{ $name }}" value="{{ $current }}" list="pilihan-{{ $key }}" autocomplete="off" placeholder="Cari nomor" data-reference @error($key) aria-invalid="true" @enderror {{ $attributes->except('placeholder')->class($class.' pr-10') }}>
        <datalist id="pilihan-{{ $key }}">@foreach ($options as $text)<option value="{{ $text }}"></option>@endforeach</datalist>
        <x-ui.icon name="search" :class="$side" />
    @elseif ($options !== null)
        <select name="{{ $name }}" @error($key) aria-invalid="true" @enderror {{ $attributes->except('placeholder')->class($class.' appearance-none pr-10') }}>
            @unless (array_key_exists('', $options))<option value="">Pilih {{ lcfirst($label) }}</option>@endunless
            @foreach ($options as $id => $text)<option value="{{ $id }}" @selected((string) $current === (string) $id)>{{ $text }}</option>@endforeach
            @if ($current !== null && $current !== '' && ! array_key_exists($current, $options) && $options)<option value="{{ $current }}" selected>{{ $current }}</option>@endif
        </select>
        @unless ($field?->kind === 'unit')<x-ui.icon name="chevron-down" :class="$side" />@endunless
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" rows="3" placeholder="{{ $placeholder }}" @error($key) aria-invalid="true" @enderror {{ $attributes->except('placeholder')->class('isian h-auto py-2') }}>{{ $current }}</textarea>
    @elseif (in_array($type, ['date', 'datetime-local'], true))
        <span class="relative block" data-date>
            <input type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" @error($key) aria-invalid="true" @enderror {{ $attributes->except('placeholder')->class($class.' peer') }}>
            <span data-date-text aria-hidden="true" class="pointer-events-none absolute inset-px flex items-center rounded-[9px] bg-white px-3 peer-focus:hidden {{ $current ? '' : 'text-abu-500' }}">{{ $current ? tanggal($current, $type === 'date' ? 'j F Y' : 'j F Y, H.i') : 'Pilih tanggal' }}</span>
            <x-ui.icon name="calendar" class="pointer-events-none absolute top-[11px] right-3 size-[18px] text-abu-600 peer-focus:hidden" />
        </span>
    @else
        <input type="{{ $type === 'number' && $field ? 'text' : $type }}" name="{{ $name }}" @if ($type === 'number') inputmode="decimal" data-number="{{ $field && ! ($bare && $field->kind === 'money') ? $field->kind : 'number' }}" data-unit="{{ $field?->kind === 'number' ? $field->arg : '' }}" @endif @if ($type !== 'password') value="{{ $current }}" @endif placeholder="{{ $placeholder }}" @error($key) aria-invalid="true" @enderror {{ $attributes->except('placeholder')->class($class.($icon ? ' pr-10' : '')) }}>
        @if ($icon)<x-ui.icon :name="$icon" :class="$side" />@endif
    @endif
    @error($key)
        <span class="mt-1 block text-[11px]/4 text-merah-700">{{ $message }}</span>
    @elseif ($hint)
        <span class="mt-1 block text-[11px]/4 text-abu-500">{{ $hint }}</span>
    @enderror
</label>
