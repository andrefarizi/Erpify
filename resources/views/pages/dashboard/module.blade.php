@extends('layouts.app')
@section('title', $module->title)
@php
    $create = array_filter($summary->documents, fn ($d) => Gate::allows($d->ability('create')));
    $latest = $summary->documents ? $summary->latest() : collect();
@endphp
@section('main')
<x-ui.head :title="$module->title" :sub="$module->about">
    @foreach (array_slice($create, 0, 1) as $type => $d)<a href="{{ route('documents.create', $type) }}" class="tombol-utama"><x-ui.icon name="plus" />Buat {{ $d->one }}</a>@endforeach
</x-ui.head>
<x-bento.grid>
    @if ($summary->documents)
        <x-bento.waiting :waiting="$waiting" :limit="3" />
        <x-bento.bars title="Dokumen dibuat" note="6 bulan terakhir" :data="$summary->months()" />
        @foreach ($summary->documents as $type => $d)
            @php($open = $summary->count(['submitted'], $type))
            @php($running = $summary->count(['approved'], $type))
            <x-bento.stat :title="$d->menu" :value="$summary->count(['draft', 'submitted', 'approved', 'rejected', 'posted'], $type)" :href="route('documents.index', $type)"
                :note="implode(', ', array_filter([$open ? $open.' '.lcfirst($d->labels['submitted']) : null, $running ? $running.' '.lcfirst($d->labels['approved']) : null])) ?: 'tidak ada yang tertunda'" />
        @endforeach
        <x-bento.tile size="2x2" title="Baru dibuat">
            @forelse ($latest as $d)
                @php($doc = $summary->documents[$d->type])
                <a href="{{ route('documents.show', [$d->type, $d->id]) }}" class="flex items-center gap-3 border-b border-abu-200 py-2.5 last:border-0 hover:text-brand-600"><span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $d->party }}</span><span class="block truncate text-xs text-abu-600">{{ $doc->title }}, {{ $d->number ?? 'draf' }}</span></span><x-ui.stamp :status="$d->status" :label="$doc->labels[$d->status]" /></a>
            @empty
                <p class="text-abu-600">Belum ada dokumen di modul ini.</p>
            @endforelse
        </x-bento.tile>
    @endif
    @foreach ($summary->masters() as $type => $n)
        @php($m = App\Support\Modules::masters()[$type])
        <x-bento.stat :title="$m->title" :value="$n" note="data tersimpan" :href="route('masters.index', $type)" />
    @endforeach
    @foreach (array_filter($module->items, fn ($i) => ! str_contains($i['url'], '/data/') && ! str_contains($i['url'], '/dokumen/')) as $item)
        <x-bento.action :label="$item['text']" :icon="$module->icon" :href="$item['url']" />
    @endforeach
</x-bento.grid>
@endsection
