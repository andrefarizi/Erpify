@props(['title', 'back' => null, 'backLabel' => null, 'sub' => null])
<div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
    <div>
        @if ($back)
            <a href="{{ $back }}" class="tak-cetak mb-1 inline-flex items-center gap-1 text-xs font-semibold text-brand-600"><x-ui.icon name="chevron-left" class="size-4" />{{ $backLabel }}</a>
        @endif
        <div class="flex flex-wrap items-center gap-3"><h1>{{ $title }}</h1>{{ $badge ?? '' }}</div>
        @if ($sub)<p class="mt-1 text-abu-600">{{ $sub }}</p>@endif
    </div>
    <div class="tak-cetak flex flex-wrap gap-2">{{ $slot }}</div>
</div>
