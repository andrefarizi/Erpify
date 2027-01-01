@props(['title', 'back' => null, 'backLabel' => null, 'sub' => null, 'number' => false])
<div class="flex flex-wrap justify-between gap-x-6 gap-y-3 {{ $back ? 'items-end' : 'items-center' }}">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-1.5 flex items-center gap-1 text-xs/[18px] font-semibold text-brand-600"><x-ui.icon name="chevron-left" class="size-4" />{{ $backLabel }}</a>
        @endif
        <div class="flex flex-wrap items-center gap-3"><h1 @class(['text-[22px]/8!' => $number])>{{ $title }}</h1>{{ $badge ?? '' }}</div>
        @if ($sub)<p class="mt-1.5 text-abu-600">{{ $sub }}</p>@endif
    </div>
    <div class="flex min-h-(--tombol) flex-wrap items-start gap-2">{{ $slot }}</div>
</div>
