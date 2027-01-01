@extends('layouts.app')
@section('title', "Cocokkan $bank->name")
@section('main')
<x-ui.head :title="'Cocokkan '.$bank->name" :back="route('cash')" back-label="Kas dan bank" :sub="$rows->isEmpty() ? 'Belum ada mutasi bank' : 'Mutasi bank '.tanggal($rows->last()->tx_date, substr($rows->last()->tx_date, 0, 7) === substr($rows->first()->tx_date, 0, 7) ? 'j' : 'j F').' sampai '.tanggal($rows->first()->tx_date, 'j F Y')">
    @can('jurnal-umum.create')
        <button type="button" data-dialog="unggah" class="tombol-putih"><x-ui.icon name="upload" />Unggah mutasi bank</button>
        <form method="post" action="{{ route('reconciliation.finish', $bank->id) }}">@csrf<button class="tombol-utama">Selesaikan</button></form>
    @endcan
</x-ui.head>
<x-ui.figures :items="$figures" />
<div class="kartu p-2">@if ($rows->isEmpty())<x-ui.empty title="Belum ada mutasi bank">Unduh mutasi dari internet banking, lalu unggah di sini.</x-ui.empty>@else<x-ui.sheet :table="$table" />@endif</div>
@if ($open)
    <x-ui.alert title="Selisih akan menjadi nol setelah {{ $open }} transaksi dicatat">Biaya administrasi dan bunga bisa langsung dibuatkan jurnal dari sini.</x-ui.alert>
@elseif ($rows->isNotEmpty())
    <x-ui.alert tone="success" title="Semua mutasi sudah punya pasangan">Tekan Selesaikan untuk menandai rekening ini sudah cocok.</x-ui.alert>
@endif
@can('jurnal-umum.create')
    <x-ui.dialog id="unggah" title="Unggah mutasi bank" :action="route('reconciliation.upload', $bank->id)" button="Unggah" :danger="false" :open="$errors->has('berkas')">
        Berkas Excel (.xlsx) atau CSV dengan kolom Tanggal, Keterangan, dan Nilai. Kolom Debit dan Kredit juga bisa dipakai. Mutasi yang sudah ada tidak diunggah dua kali.
        <x-slot:fields><x-ui.field label="Berkas mutasi" name="berkas" type="file" accept=".csv,.xlsx" class="py-2" required /></x-slot:fields>
    </x-ui.dialog>
    @if ($noting)
        <x-ui.dialog id="catat" open title="Catat ke jurnal" :action="route('reconciliation.book', [$bank->id, $noting->id])" button="Catat" :danger="false">
            {{ $noting->description }}, {{ tanggal($noting->tx_date, 'j F Y') }}, {{ rupiah($noting->amount) }}
            <x-slot:fields>
                <x-ui.field label="Akun" name="akun" :options="$accounts" :value="$noting->account" required />
                <x-ui.field label="Keterangan" name="keterangan" :value="['5350' => 'Biaya administrasi ', '4900' => 'Bunga '][$noting->account] ?? null ? ['5350' => 'Biaya administrasi ', '4900' => 'Bunga '][$noting->account].$bank->name : $noting->description" required maxlength="200" />
            </x-slot:fields>
        </x-ui.dialog>
    @elseif ($pairing)
        <x-ui.dialog id="pasangkan" open title="Pilih pasangan" :action="route('reconciliation.pair', [$bank->id, $pairing->id])" button="Pasangkan" :danger="false" width="max-w-[620px]">
            {{ $pairing->description }}, {{ tanggal($pairing->tx_date, 'j F Y') }}, {{ rupiah($pairing->amount) }}. Yang nilainya paling mirip ada di atas.
            <x-slot:fields>
                @error('pasangan')<p class="font-semibold text-merah-700">{{ $message }}</p>@enderror
                <div class="max-h-[320px] overflow-y-auto rounded-[10px] border border-abu-200">
                    @foreach ($choices as $c)
                        <label class="flex cursor-pointer items-center gap-3 border-b border-abu-200 px-4 py-2.5 last:border-0 hover:bg-abu-50"><input type="radio" name="pasangan" value="{{ $c['key'] }}" class="size-4 accent-brand-600" @checked($loop->first) required>
                            <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $c['party'] }}</span><span class="block text-xs/[18px] text-abu-600">{{ $c['number'] }}, {{ lcfirst($c['kind']) }}</span></span><span class="font-semibold">{{ rupiah($c['amount']) }}</span></label>
                    @endforeach
                </div>
                <p class="text-xs/[18px] text-abu-600">Bukan dari daftar ini? <a class="font-semibold text-brand-600 hover:underline" href="{{ route('reconciliation', ['rekening' => $bank->id, 'catat' => $pairing->id]) }}">Catat ke jurnal</a></p>
            </x-slot:fields>
        </x-ui.dialog>
    @endif
@endcan
@endsection
