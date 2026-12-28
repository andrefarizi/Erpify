@props(['status', 'label' => null])
@php
    $style = [
        'draft' => ['Draf', 'bg-abu-100 text-abu-600'], 'submitted' => ['Menunggu', 'bg-kuning-50 text-kuning-700'], 'approved' => ['Disetujui', 'bg-hijau-50 text-hijau-700'],
        'rejected' => ['Ditolak', 'bg-merah-50 text-merah-700'], 'posted' => ['Diposting', 'bg-brand-50 text-brand-600'], 'void' => ['Batal', 'bg-abu-100 text-abu-500'],
    ][$status];
@endphp
<span class="inline-flex rounded-full px-2.5 py-1 text-[11px]/4 font-semibold whitespace-nowrap {{ $style[1] }}">{{ $label ?? $style[0] }}</span>
