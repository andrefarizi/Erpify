{{-- Deretan kartu angka. $items: daftar [judul, angka, keterangan atau null] --}}
@props(['items'])
<div {{ $attributes->class(['grid items-start gap-4 sm:grid-cols-2', count($items) === 3 ? 'xl:grid-cols-3' : 'xl:grid-cols-4']) }}>
    @foreach ($items as [$title, $big, $note])
        <div class="kartu px-5 py-[18px]"><p class="text-xs/[18px] text-abu-600">{{ $title }}</p><p class="mt-1 truncate text-2xl/8 font-bold tracking-tight">{{ $big }}</p>@if ($note !== null)<p class="mt-1 truncate text-xs/[18px] text-abu-600">{{ $note }}</p>@endif</div>
    @endforeach
</div>
