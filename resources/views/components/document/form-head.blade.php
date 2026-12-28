{{-- Judul dan tombol simpan untuk semua formulir dokumen --}}
@props(['doc', 'row'])
<x-ui.head :title="($row ? 'Ubah ' : 'Buat ').$doc->one" :back="$row ? route('documents.show', [$doc->type, $row->id]) : route('documents.index', $doc->type)" :back-label="$row->number ?? $doc->title">
    <button name="aksi" value="draf" class="tombol-putih">Simpan sebagai draf</button>
    @can($doc->submitAbility())<button name="aksi" value="ajukan" class="tombol-utama">{{ $doc->submitLabel() }}</button>@endcan
</x-ui.head>
@if ($errors->any() && ! $errors->has('aturan'))
    <x-ui.alert tone="danger" title="Ada isian yang perlu diperbaiki"><ul>@foreach (array_slice(array_unique($errors->all()), 0, 8) as $e)<li>{{ $e }}</li>@endforeach</ul></x-ui.alert>
@endif
