@props(['title', 'action' => null])
<div class="flex flex-col items-center px-6 py-[92px] text-center">
    <x-ui.mark class="size-7" />
    <p class="mt-4 text-[15px]/5 font-semibold">{{ $title }}</p>
    <div class="mt-1 max-w-[356px] text-abu-600">{{ $slot }}</div>
    @if ($action)<div class="mt-4">{{ $action }}</div>@endif
</div>
