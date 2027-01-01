{{-- Isi dokumen: keterangan, tabel baris, dan jumlahnya. Dipakai di rincian dan di kertas cetak. --}}
@props(['doc', 'values', 'lines', 'totals', 'paper' => false])
<dl class="{{ $paper ? 'grid grid-cols-3 gap-x-6 gap-y-4' : 'flex flex-wrap gap-x-6 gap-y-4' }}">
    @foreach ($doc->detail as $label => $key)
        <div @class(['w-40' => ! $paper])><dt class="text-xs/[18px] text-abu-600">{{ $label }}</dt><dd class="mt-0.5 font-semibold wrap-break-word">{{ isset($doc->known[$key]) ? $doc->known[$key]->show($values[$key] ?? null, true) : ($values[$key] ?? '-') }}</dd></div>
    @endforeach
</dl>
<div class="{{ $paper ? 'mt-7' : 'mt-5' }}"><x-ui.table :columns="$doc->lineDetail" :rows="$lines" /></div>
@if ($totals)<div class="mt-5 flex justify-end"><x-document.totals :totals="$totals" /></div>@endif
@if ($values['catatan'] ?? null)<div class="mt-5 border-t border-abu-200 pt-4"><p class="text-xs/[18px] text-abu-600">Catatan</p><p>{{ $values['catatan'] }}</p></div>@endif
