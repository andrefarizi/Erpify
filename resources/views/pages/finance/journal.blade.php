@extends('layouts.app')
@section('title', $entry->number)
@section('main')
<x-ui.head :title="$entry->number" number :back="route('journals')" back-label="Jurnal umum" :sub="$entry->description.', '.tanggal($entry->entry_date, 'j F Y')">
    <x-slot:badge><x-ui.stamp label="Diposting" /></x-slot:badge>
    @if ($source)<a href="{{ route('documents.show', [$source['type'], $source['id']]) }}" class="tombol-putih"><x-ui.icon name="file-text" />Buka {{ $source['number'] }}</a>@endif
</x-ui.head>
<section class="kartu p-5">
    <dl class="flex flex-wrap gap-x-6 gap-y-4">@foreach (['Tanggal' => tanggal($entry->entry_date, 'j F Y'), 'Keterangan' => $entry->description, 'Sumber' => $source ? 'Otomatis dari dokumen' : 'Otomatis', 'Dibuat oleh' => $entry->author ?? 'Sistem'] as $label => $text)<div class="max-w-[420px] min-w-[200px]"><dt class="text-xs/[18px] text-abu-600">{{ $label }}</dt><dd class="mt-0.5 font-semibold">{{ $text }}</dd></div>@endforeach</dl>
</section>
<section class="kartu px-5 pt-[26px] pb-5"><h2>Baris jurnal</h2><div class="mt-3"><x-ui.sheet :table="$table" /></div></section>
<p class="text-abu-600">Jurnal yang sudah diposting tidak bisa diubah. Untuk mengoreksinya, batalkan dokumennya atau buat jurnal manual.</p>
@endsection
