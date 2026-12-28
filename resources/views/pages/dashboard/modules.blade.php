@extends('layouts.app')
@section('title', 'Semua modul')
@section('main')
<x-ui.head title="Semua modul" sub="Pilih modul yang ingin dibuka." />
<x-bento.grid>
    @foreach ($modules as $slug => $m)
        {{-- Modul harian dibuat lebih besar supaya cepat ditemukan --}}
        <x-bento.action :label="$m->title" :icon="$m->icon" :href="route('modules.show', $slug)" :note="$m->about" :badge="isset($waiting[$slug]) ? $waiting[$slug].' menunggu' : null" :size="$loop->index < 2 ? '2x1' : '1x1'" />
    @endforeach
</x-bento.grid>
@endsection
