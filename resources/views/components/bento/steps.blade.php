@props(['tile'])
<x-bento.tile :size="$tile['size']" class="justify-between gap-4">
    <h2 class="text-[15px]/5 tracking-normal">{{ $tile['title'] }}</h2>
    <dl class="flex flex-wrap gap-4">
        @foreach ($tile['items'] as $label => $value)
            <div class="flex min-w-24 flex-1 items-center gap-4"><div class="flex min-w-0 flex-1 flex-col-reverse"><dt class="truncate text-xs/[18px] text-abu-600">{{ $label }}</dt><dd class="text-[26px]/[34px] font-bold tracking-tight whitespace-nowrap">{{ is_int($value) ? angka($value) : $value }}</dd></div>@if ($tile['arrows'] && ! $loop->last)<x-ui.icon name="chevron-right" class="hidden size-[18px] text-abu-600 sm:block" />@endif</div>
        @endforeach
    </dl>
</x-bento.tile>
