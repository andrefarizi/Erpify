@extends('layouts.base')
@section('title', 'Pilih cabang')
@section('body')
<main class="mx-auto max-w-[420px] space-y-6 px-6 py-16">
    <x-ui.logo />
    <div><h1>Bekerja di mana hari ini?</h1><p class="mt-1 text-abu-600">Anda bisa berpindah kapan saja dari menu kiri.</p></div>
    @forelse ($branches->groupBy('company') as $company => $list)
        <section class="space-y-2">
            <h2>{{ $company }}</h2>
            @foreach ($list as $b)
                <form method="post">@csrf<input type="hidden" name="branch_id" value="{{ $b->id }}">
                    <button class="kartu flex w-full items-center p-4 text-left font-semibold hover:border-brand-600">{{ $b->name }}<span class="flex-1"></span><x-ui.icon name="chevron-right" /></button>
                </form>
            @endforeach
        </section>
    @empty
        <x-ui.alert tone="warning" title="Akun Anda belum punya akses ke cabang mana pun">Minta admin perusahaan memberi peran untuk akun ini.</x-ui.alert>
    @endforelse
    <form method="post" action="{{ route('logout') }}">@csrf<button class="tombol-teks px-0">Keluar</button></form>
</main>
@endsection
