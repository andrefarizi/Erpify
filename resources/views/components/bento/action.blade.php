@props(['tile'])
<x-bento.tile :href="$tile['href']" :size="$tile['size']" class="justify-between gap-4">
    <span class="grid size-10 place-items-center rounded-[10px] bg-brand-50 text-brand-600"><x-ui.icon :name="$tile['icon']" class="size-[22px]" /></span>
    <span class="min-w-0"><span class="block truncate {{ $tile['note'] ? 'text-[15px]/5' : '' }} font-semibold">{{ $tile['label'] }}</span>@if ($tile['note'])<span class="mt-0.5 block truncate text-xs/[18px] text-abu-600">{{ $tile['note'] }}</span>@endif</span>
</x-bento.tile>
