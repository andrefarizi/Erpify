@extends('layouts.app')
@section('title', 'Kas dan bank')
@section('main')
<x-ui.head title="Kas dan bank" :sub="'Saldo semua rekening per '.tanggal($until, 'j F Y')">
    @can('jurnal-umum.create')
        <button type="button" data-dialog="pindah" class="tombol-putih"><x-ui.icon name="transfer" />Pindah antar rekening</button>
        <a href="{{ route('documents.create', 'jurnal-umum') }}" class="tombol-utama"><x-ui.icon name="plus" />Catat transaksi</a>
    @endcan
</x-ui.head>
<x-ui.figures :items="$figures" />
<section class="kartu px-5 pt-[26px] pb-5"><h2>Rekening</h2><div class="mt-3"><x-ui.sheet :table="$table" /></div></section>
@php($labels = array_map(fn ($m) => tanggal("$m-01", 'M'), array_keys($months)))
@php($year = substr(array_key_last($months), 0, 4))
<section class="kartu flex h-[360px] flex-col px-5 pt-[26px] pb-3">
    <h2>Uang masuk dan keluar {{ $year }}, dalam juta rupiah</h2>
    <x-ui.legend class="mt-[18px]" :names="['Masuk', 'Keluar']" dot="rounded-[3px]" />
    <x-ui.bars class="mt-8" title="Uang masuk dan keluar {{ $year }}" :$labels :max="5" :series="['Masuk' => array_map(fn ($m) => round($m[0] / 1e6), array_values($months)), 'Keluar' => array_map(fn ($m) => round($m[1] / 1e6), array_values($months))]" />
</section>
@can('jurnal-umum.create')
    @php($names = $banks->pluck('name', 'name')->all())
    <x-ui.dialog id="pindah" title="Pindah antar rekening" :action="route('cash.transfer')" button="Pindahkan" :danger="false" :open="$errors->hasAny(['dari', 'ke', 'jumlah', 'tanggal'])">
        Saldo kedua rekening langsung berubah dan jurnalnya dibuat otomatis.
        <x-slot:fields>
            <x-ui.field label="Dari rekening" name="dari" :options="$names" required />
            <x-ui.field label="Ke rekening" name="ke" :options="$names" required />
            <div class="grid grid-cols-2 gap-4"><x-ui.field :field="App\Support\Field::parse('Jumlah|money')" name="jumlah" /><x-ui.field label="Tanggal" name="tanggal" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
        </x-slot:fields>
    </x-ui.dialog>
@endcan
@endsection
