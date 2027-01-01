{{-- Isi satu sel: tulisan, angka, atau App\Support\Cell --}}
@props(['cell'])
@if (! $cell instanceof App\Support\Cell)
    <span class="block truncate">{{ App\Support\Table::show($cell) }}</span>
@else
    @php($tag = $cell->dialog ? 'button' : ($cell->href ? 'a' : 'span'))
    <{{ $tag }} @if ($cell->href) href="{{ $cell->href }}" @elseif ($cell->dialog) type="button" data-dialog="{{ $cell->dialog }}" @endif @class(['relative z-1 max-w-full align-middle', 'inline-block' => $cell->stamp !== null || $cell->dot, 'block' => $cell->stamp === null && ! $cell->dot, 'hover:underline' => $cell->href])>
        @if ($cell->stamp !== null)<x-ui.stamp :label="$cell->value" :status="$cell->stamp ?: null" />
        @elseif ($cell->dot)<x-document.number :color="$cell->dot" :value="$cell->value" />
        @elseif ($cell->meter !== null)<x-ui.meter :value="$cell->meter" />
        @elseif ($cell->avatar)<span class="flex min-w-0 items-center gap-2"><x-ui.avatar :name="$cell->avatar" /><span class="min-w-0"><span class="block truncate font-semibold">{{ $cell->value }}</span>@if ($cell->sub)<span class="block truncate text-xs/[18px] text-abu-600">{{ $cell->sub }}</span>@endif</span></span>
        @else<span class="block truncate {{ $cell->class }}">{{ App\Support\Table::show($cell->value) }}</span>@if ($cell->sub)<span class="block truncate text-xs/[18px] text-abu-600">{{ $cell->sub }}</span>@endif
        @endif
    </{{ $tag }}>
@endif
