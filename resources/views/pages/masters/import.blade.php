@extends('layouts.app')
@section('title', 'Impor '.$master->one)
@section('main')
@if ($step === 2)<form method="post" action="{{ route('masters.import.store', $master->type) }}" class="space-y-6">@csrf @endif
<x-ui.head :title="'Impor '.$master->one.' dari Excel'" :back="route('masters.index', $master->type)" :back-label="$master->title">
    @if ($step === 2)
        <button form="ganti" class="tombol-putih">Ganti berkas</button>
        @if ($ready = count($groups['baru']) + count($groups['lama']))<button class="tombol-utama">Impor {{ angka($ready) }} {{ $master->one }}</button>@else<button name="aksi" value="periksa" class="tombol-utama">Periksa lagi</button>@endif
    @endif
</x-ui.head>
<ol class="grid gap-2 sm:grid-cols-3">
    @foreach (['Unggah berkas', 'Periksa data', 'Selesai'] as $text)
        @php($n = $loop->iteration)
        <li class="flex h-11 items-center gap-2.5 rounded-[10px] px-3.5 font-semibold {{ $n === $step && $step < 3 ? 'bg-brand-50' : '' }} {{ $n > $step ? 'text-abu-500' : '' }}" @if ($n === $step) aria-current="step" @endif>
            <span class="grid size-6 place-items-center rounded-full text-xs/[18px] text-white {{ $n > $step ? 'bg-abu-300' : 'bg-brand-600' }}">@if ($n < $step || $step === 3)<x-ui.icon name="check" class="size-3.5" />@else{{ $n }}@endif</span>{{ $text }}
        </li>
    @endforeach
</ol>
@if ($step === 1)
    <x-ui.alert title="Pakai berkas contoh supaya kolomnya sesuai">Isi satu baris untuk satu {{ $master->one }}. Kode yang sudah ada akan diperbarui.</x-ui.alert>
    <a href="{{ route('masters.import.template', $master->type) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh berkas contoh</a>
    <form method="post" action="{{ route('masters.import.check', $master->type) }}" enctype="multipart/form-data" data-drop>
        @csrf
        <label class="flex h-[126px] cursor-pointer flex-col items-center justify-center rounded-[10px] border border-dashed border-abu-300 text-center focus-within:border-brand-600 hover:border-brand-600">
            <x-ui.icon name="upload" class="size-[22px]" /><span class="mt-2 font-semibold">Tarik berkas Excel ke sini, atau pilih dari komputer</span><span class="mt-2 text-xs/[18px] text-abu-600">XLSX atau CSV, paling besar 10 MB</span>
            <input type="file" name="berkas" accept=".xlsx,.csv" class="sr-only" required>
        </label>
        @error('berkas')<p class="mt-2 font-semibold text-merah-700" role="alert">{{ $message }}</p>@enderror
    </form>
@elseif ($step === 2)
    @if ($bad = count($groups['salah']))
        <x-ui.alert tone="danger" :title="angka($bad).' dari '.angka($total).' baris bermasalah dan akan dilewati'">Perbaiki langsung di tabel, atau unggah ulang berkasnya.</x-ui.alert>
    @else
        <x-ui.alert tone="success" :title="'Semua '.angka($total).' baris siap diimpor'" />
    @endif
    <x-ui.tabs label="Hasil pemeriksaan" :items="[['Bermasalah '.angka($bad), route('masters.import', [$master->type, 'tab' => 'salah']), $tab === 'salah'], [ucfirst($master->one).' baru '.angka(count($groups['baru'])), route('masters.import', [$master->type, 'tab' => 'baru']), $tab === 'baru'], ['Diperbarui '.angka(count($groups['lama'])), route('masters.import', [$master->type, 'tab' => 'lama']), $tab === 'lama']]" />
    <div class="kartu overflow-x-auto p-2">
        @if (! $groups[$tab])
            <x-ui.empty title="Tidak ada baris di sini">Buka tab lain untuk melihat isi berkasnya.</x-ui.empty>
        @else
            <table class="tabel min-w-[900px] table-fixed">
                <colgroup><col style="width: 70px">@foreach ($columns as $c)<col @if ($c !== 'name') style="width: 140px" @endif>@endforeach<col style="width: 280px"></colgroup>
                <thead><tr><th class="angka">Baris</th>@foreach ($columns as $c)<th>{{ $master->fields[$c]->label }}</th>@endforeach<th>{{ $tab === 'salah' ? 'Masalah' : '' }}</th></tr></thead>
                <tbody>
                    @foreach (array_slice($groups[$tab], 0, 100, true) as $n => $row)
                        <tr><td class="angka text-abu-600">{{ $n }}</td>
                            @foreach ($columns as $c)<td class="px-1.5!">@if ($tab === 'salah')<input name="baris[{{ $n }}][{{ $c }}]" value="{{ $row['raw'][$c] ?? '' }}" class="isian" aria-label="{{ $master->fields[$c]->label }} baris {{ $n }}">@else<span class="block truncate px-1.5">{{ ($row['raw'][$c] ?? '') === '' ? '-' : $row['raw'][$c] }}</span>@endif</td>@endforeach
                            <td class="font-semibold whitespace-normal text-merah-700">{{ $row['masalah'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @if (count($groups[$tab]) > 100)<p class="text-xs/[18px] text-abu-600">Hanya 100 baris pertama yang ditampilkan. Semua baris tetap ikut diimpor.</p>@endif
@else
    <x-ui.alert tone="success" :title="angka($result['baru'] + $result['lama']).' '.$master->one.' berhasil diimpor'">{{ angka($result['baru']) }} {{ $master->one }} baru dan {{ angka($result['lama']) }} {{ $master->one }} diperbarui. {{ angka(count($result['dilewati'])) }} baris dilewati.</x-ui.alert>
    <div class="flex flex-wrap gap-2"><a href="{{ route('masters.index', $master->type) }}" class="tombol-utama">Lihat {{ $master->one }} baru</a>@if ($result['dilewati'])<a href="{{ route('masters.import.skipped', $master->type) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh baris yang dilewati</a>@endif</div>
@endif
@if ($step === 2)</form><form id="ganti" method="post" action="{{ route('masters.import.check', $master->type) }}">@csrf<input type="hidden" name="ulang" value="1"></form>@endif
@endsection
