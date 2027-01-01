{{-- Baris tab. $items: daftar [tulisan, alamat, sedang dibuka] --}}
@props(['items', 'label' => 'Bagian'])
<nav class="flex gap-5 overflow-x-auto border-b border-abu-200" aria-label="{{ $label }}">
    @foreach ($items as [$text, $url, $on])
        <a href="{{ $url }}" @if ($on) aria-current="page" @endif class="-mb-px flex h-(--tab) items-center border-b-2 px-1 whitespace-nowrap {{ $on ? 'border-brand-600 font-semibold text-brand-600' : 'border-transparent text-abu-600 hover:text-abu-900' }}">{{ $text }}</a>
    @endforeach
</nav>
