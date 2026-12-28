@props(['label', 'icon', 'href', 'note' => null, 'badge' => null, 'size' => '1x1'])
<x-bento.tile :href="$href" :size="$size" class="justify-between gap-4">
    <span class="flex items-start justify-between"><span class="grid size-10 place-items-center rounded-[10px] bg-brand-50 text-brand-600"><x-ui.icon :name="$icon" class="size-[22px]" /></span>@if ($badge)<span class="rounded-full bg-kuning-50 px-2.5 py-1 text-[11px]/4 font-semibold text-kuning-700">{{ $badge }}</span>@endif</span>
    <span><span class="block text-[15px]/6 font-semibold">{{ $label }}</span>@if ($note)<span class="block text-xs text-abu-600">{{ $note }}</span>@endif</span>
</x-bento.tile>
