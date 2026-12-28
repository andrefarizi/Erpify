@props(['title', 'note' => null, 'data', 'size' => '2x2'])
@php($max = max(1, ...array_values($data)))
<x-bento.tile :size="$size" :title="$title" :note="$note">
    <dl class="flex min-h-44 flex-1 gap-2 sm:gap-4">
        @foreach ($data as $label => $value)
            <div class="flex flex-1 flex-col-reverse items-center gap-1.5">
                <dt class="text-[11px]/4 text-abu-600">{{ $label }}</dt>
                <dd class="flex w-full flex-1 flex-col items-center justify-end gap-1 border-b border-abu-300"><span class="text-xs font-semibold">{{ $value }}</span><span class="w-full max-w-10 rounded-t bg-brand-500" style="height: {{ round($value / $max * 82) }}%"></span></dd>
            </div>
        @endforeach
    </dl>
</x-bento.tile>
