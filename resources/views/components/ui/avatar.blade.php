@props(['name', 'size' => 'size-7 text-[11px]/4'])
<span class="grid shrink-0 place-items-center rounded-full bg-brand-50 font-semibold text-brand-600 {{ $size }}" aria-hidden="true">{{ Str::upper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($name)), 0, 2)))) }}</span>
