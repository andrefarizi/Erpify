{{-- Nama warna di grafik batang, urutannya sama dengan serinya. --}}
@props(['names', 'dot' => 'rounded-full'])
<span {{ $attributes->class(['flex gap-4 text-xs/[18px] text-abu-600']) }}>@foreach ($names as $i => $name)<span class="flex items-center gap-1.5"><span class="size-2.5 {{ $dot }} {{ ['bg-brand-400', 'bg-kuning-500'][$i] }}"></span>{{ $name }}</span>@endforeach</span>
