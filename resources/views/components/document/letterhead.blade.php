{{-- Kop dan kolom tanda tangan, hanya muncul di kertas --}}
@props(['doc', 'part'])
@if ($part === 'top')
    <div class="hanya-cetak mb-6 border-b-2 border-abu-900 pb-4"><p class="text-lg font-bold">{{ session('company') }}</p><p>Cabang {{ session('branch') }}</p><p class="mt-4 text-xl font-bold">{{ $doc->title }}</p></div>
@else
    <div class="hanya-cetak mt-12"><div class="grid grid-cols-3 gap-10">@foreach (['Dibuat oleh', 'Disetujui oleh', 'Diterima oleh'] as $who)<div><p class="mb-16">{{ $who }}</p><div class="border-t border-abu-400"></div></div>@endforeach</div></div>
@endif
