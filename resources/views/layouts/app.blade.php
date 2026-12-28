@extends('layouts.base')
@php
    $docs = collect(config('documents'));
    $link = fn ($doc, $type) => [$doc['menu'], route('documents.index', $type), "{$doc['table']}.view", "dokumen/$type*"];
    $menu = [
        ['Beranda', 'home', [['Ringkasan', route('home'), null, '/']]],
        ['Pembelian', 'shopping-cart', $docs->where('module', 'Pembelian')->map($link)->values()->all()],
        ['Gudang', 'building-warehouse', [['Stok', route('stock'), 'stock.view', 'stok*'], ['Umur stok', route('stock.aging'), 'stock.view', 'umur-stok'], ...$docs->where('module', 'Gudang')->map($link)->values()]],
        ['Keuangan', 'building-bank', [['Jurnal', route('journals'), 'journals.view', 'jurnal*'], ['Neraca saldo', route('trial-balance'), 'journals.view', 'neraca-saldo'], ['Pemeriksaan data', route('integrity'), 'journals.view', 'pemeriksaan-data']]],
        ['Data induk', 'package', collect(config('masters'))->map(fn ($m, $type) => [$m['title'], route('masters.index', $type), 'master_data.view', "data/$type*"])->values()->all()],
        ['Pengaturan', 'settings', [['Pengguna', route('users'), 'users.manage', 'pengguna'], ['Hak akses', route('roles'), 'users.manage', 'hak-akses'], ['Riwayat perubahan', route('audit'), 'audit_logs.view', 'riwayat']]],
    ];
@endphp
@section('body')
<div class="lg:flex">
    <aside id="menu" class="tak-cetak hidden w-full shrink-0 border-r border-abu-200 bg-white lg:sticky lg:top-0 lg:block lg:h-screen lg:w-62 lg:overflow-y-auto">
        <div class="hidden px-5 pt-5 lg:block"><x-logo /></div>
        <a href="{{ route('branch') }}" class="m-4 flex items-center gap-2 rounded-[10px] bg-abu-50 px-3 py-2 hover:bg-abu-100">
            <span class="min-w-0 flex-1"><span class="block truncate text-xs font-semibold">{{ session('company') }}</span><span class="block text-[11px]/4 text-abu-600">Cabang {{ session('branch') }}</span></span>
            <x-icon name="chevron-down" />
        </a>
        <nav class="px-3 pb-6" aria-label="Menu utama">
            @foreach ($menu as [$label, $icon, $items])
                @php($items = array_filter($items, fn ($i) => $i[2] === null || Gate::allows($i[2])))
                @continue(! $items)
                @php($open = collect($items)->contains(fn ($i) => request()->is($i[3])))
                <details class="group" @if ($open) open @endif>
                    <summary class="flex h-10 list-none items-center gap-3 rounded-[10px] px-3 font-semibold hover:bg-abu-50 {{ $open ? '' : 'text-abu-600' }}"><x-icon :name="$icon" :class="'size-5 '.($open ? 'text-brand-600' : '')" />{{ $label }}</summary>
                    @foreach ($items as [$text, $url, , $match])
                        @php($on = request()->is($match))
                        <a href="{{ $url }}" @if ($on) aria-current="page" @endif class="flex h-9 items-center rounded-[10px] pl-11 {{ $on ? 'bg-brand-50 font-semibold text-brand-600' : 'text-abu-600 hover:bg-abu-50' }}">{{ $text }}</a>
                    @endforeach
                </details>
            @endforeach
        </nav>
    </aside>
    <div class="min-w-0 flex-1">
        <header class="tak-cetak flex h-16 items-center gap-3 border-b border-abu-200 bg-white px-4 lg:px-8">
            <button type="button" data-menu class="tombol px-2 lg:hidden" aria-label="Buka menu"><x-icon name="menu-2" class="size-6" /></button>
            <span class="lg:hidden"><x-logo /></span>
            <span class="flex-1"></span>
            <span class="hidden font-semibold sm:block">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="tombol-teks px-2" aria-label="Keluar" title="Keluar"><x-icon name="logout" class="size-5" /></button></form>
        </header>
        <main class="mx-auto max-w-[1280px] space-y-6 px-4 py-6 lg:px-8">
            @if (session('ok'))<x-alert tone="success" :title="session('ok')" />@endif
            @error('aturan')<x-alert tone="danger" title="Belum bisa dilanjutkan">{{ $message }}</x-alert>@enderror
            @yield('main')
        </main>
    </div>
</div>
@endsection
