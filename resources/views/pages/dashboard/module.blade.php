@extends('layouts.app')
@section('title', $menu->title)
@section('main')
<x-ui.head :title="$summary->title ?? $menu->title" :sub="$summary->about ?? $menu->about">
    @foreach ($buttons = array_values(array_filter($summary?->buttons() ?? [], fn ($b) => $b[2])) as [$label, $icon, $url])
        <a href="{{ $url }}" class="{{ $loop->last ? 'tombol-utama' : 'tombol-putih' }}">@if ($icon)<x-ui.icon :name="$icon" />@endif{{ $label }}</a>
    @endforeach
</x-ui.head>
<x-bento.grid :tiles="$summary?->tiles() ?? array_map(fn ($i) => ['type' => 'action', 'size' => '1x1', 'label' => $i['text'], 'icon' => $menu->icon, 'href' => $i['url'], 'note' => null], $menu->items)" />
@endsection
