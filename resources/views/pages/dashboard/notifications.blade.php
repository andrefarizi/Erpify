@extends('layouts.app')
@section('title', 'Notifikasi')
@section('main')
<x-ui.head title="Notifikasi" sub="Kabar dari semua modul yang Anda ikuti. Yang terbaru ada di atas."><a href="{{ route('profile') }}#notifikasi" class="tombol-putih"><x-ui.icon name="settings" />Atur notifikasi</a></x-ui.head>
<div class="kartu overflow-hidden">
    @forelse ($rows as $r)
        <a href="{{ $r->url }}" class="flex items-start gap-3 border-b border-abu-200 px-5 py-4 last:border-0 {{ $r->unread ? 'bg-brand-50 hover:bg-brand-100/50' : 'hover:bg-abu-50' }}">
            <x-ui.icon :name="$r->icon" class="mt-0.5 size-[22px] {{ $r->unread ? 'text-brand-600' : 'text-abu-600' }}" />
            <span class="min-w-0"><span class="block text-[15px]/6 {{ $r->unread ? 'font-semibold' : '' }}">{{ $r->title }}</span><span class="block text-xs/[18px] text-abu-600">{{ $r->note }}</span></span>
        </a>
    @empty
        <x-ui.empty title="Belum ada kabar">Kabar dari dokumen dan stok akan muncul di sini.</x-ui.empty>
    @endforelse
</div>
@endsection
