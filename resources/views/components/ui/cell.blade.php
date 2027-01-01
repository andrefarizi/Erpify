{{-- Isi satu sel tabel sesuai aturan Column --}}
@props(['column', 'row', 'color' => null, 'href' => null])
@php
    $text = $column->text($row);
    $sub = $column->sub ? ($row[$column->sub] ?? null) : null;
    $weight = $column->bold ? 'font-semibold' : '';
@endphp
@if ($column->key === 'status' && ! $column->stamp && isset($row['state']))
    <x-ui.stamp :status="$row['state']" :label="$text" />
@elseif ($column->stamp)
    @if ($text !== '-')<x-ui.stamp :label="$text" />@endif
@elseif ($column->key === 'number')
    <x-document.number :color="$color" :value="$row['number'] ?? null" />
@elseif ($column->field?->kind === 'doc' && $text !== '-')
    <x-document.number :color="App\Support\Modules::documents()[$column->field->arg]->color" :value="$text" />
@elseif ($column->field?->kind === 'meter' && $text !== '-')
    <x-ui.meter :value="$text" />
@elseif ($column->avatar && $text !== '-')
    <span class="flex min-w-0 items-center gap-2"><x-ui.avatar :name="$text" /><span class="min-w-0"><span class="block truncate {{ $weight }}">{{ $text }}</span>@if ($sub)<span class="block truncate text-xs/[18px] text-abu-600">{{ $sub }}</span>@endif</span></span>
@else
    <span @class(['block truncate', $weight, 'font-semibold text-merah-700' => $column->right && str_starts_with($text, '-') && strlen($text) > 1])>{{ $text }}</span>
    @if ($sub)<span class="block truncate text-xs/[18px] text-abu-600">{{ $sub }}</span>@endif
@endif
