{{-- Saringan status di daftar dokumen --}}
@props(['doc', 'counts'])
<nav class="flex gap-5 overflow-x-auto border-b border-abu-200" aria-label="Saring status">
    @foreach (['' => 'Semua'] + $doc->labels as $key => $label)
        @php($n = $key === '' ? $counts->sum() : ($counts[$key] ?? 0))
        @continue($key !== '' && ! $n && request('status') !== $key)
        @php($on = (string) request('status') === (string) $key)
        <a href="{{ route('documents.index', [$doc->type, 'status' => $key ?: null, 'q' => request('q')]) }}" @if ($on) aria-current="true" @endif class="flex h-11 items-center border-b-2 px-1 whitespace-nowrap {{ $on ? 'border-brand-600 font-semibold text-brand-600' : 'border-transparent text-abu-600' }}">{{ $label }} {{ $n }}</a>
    @endforeach
</nav>
