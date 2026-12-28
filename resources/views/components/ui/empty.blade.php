@props(['title'])
<div class="flex flex-col items-center gap-1 px-6 py-16 text-center">
    <x-ui.icon name="inbox" class="mb-2 size-8 text-abu-400" />
    <p class="text-[15px] font-semibold">{{ $title }}</p>
    <div class="text-abu-600">{{ $slot }}</div>
</div>
