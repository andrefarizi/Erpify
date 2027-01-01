@extends('layouts.app')
@section('title', 'Laporan')
@section('main')
<x-ui.head title="Laporan" sub="Semua laporan bisa diunduh ke Excel atau PDF">
    @can('books.close')<a href="{{ route('closing') }}" class="tombol-putih"><x-ui.icon name="lock" />Tutup buku</a>@endcan
</x-ui.head>
<div class="grid items-start gap-10 lg:grid-cols-3">
    @foreach ($groups as $title => $reports)
        <section class="kartu px-5 pt-[26px] pb-5">
            <h2>{{ $title }}</h2>
            <div class="mt-[18px]">
                @foreach ($reports as $slug => [, $name, $about])
                    <a href="{{ route('reports.show', $slug) }}" class="flex items-center gap-3 border-b border-abu-200 py-3 hover:bg-abu-50">
                        <x-ui.icon name="file-text" class="size-5 text-abu-600" />
                        <span class="min-w-0 flex-1"><span class="block font-semibold text-brand-600">{{ $name }}</span><span class="block text-xs/[18px] text-abu-600">{{ $about }}</span></span>
                        <x-ui.icon name="chevron-right" class="text-abu-600" />
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection
