@extends('layouts.app')
@section('title', $kind->title)
@section('main')
<x-ui.head :title="$kind->title" :sub="$kind->about">
    <a href="{{ route('bills.export', $kind->slug) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh</a>
    @if ($kind->slug === 'hutang')
        @can('pembayaran.create')<button type="button" data-dialog="bayar" class="tombol-utama">Bayar beberapa tagihan</button>@endcan
    @else
        @can('uang-masuk.create')
            <button type="button" data-dialog="ingatkan" class="tombol-putih"><x-ui.icon name="send" />Kirim pengingat</button>
            <a href="{{ route('documents.create', 'uang-masuk') }}" class="tombol-utama">Catat pembayaran</a>
        @endcan
    @endif
</x-ui.head>
<x-ui.figures :items="$figures" />
<x-ui.tabs :items="[['Umur per '.$kind->who, route('bills', $kind->slug), $tab === 'umur'], ['Semua tagihan', route('bills', [$kind->slug, 'tab' => 'semua']), $tab === 'semua'], ['Jadwal jatuh tempo', route('bills', [$kind->slug, 'tab' => 'jadwal']), $tab === 'jadwal']]" />
@if ($tab === 'semua')<form class="flex" data-auto-submit><input type="hidden" name="tab" value="semua"><x-ui.search :placeholder="'Cari nomor atau '.$kind->who" /></form>@endif
<div class="kartu p-2">@if ($table->rows)<x-ui.sheet :table="$table" />@else<x-ui.empty title="Tidak ada yang cocok">Semua {{ $kind->one }} sudah lunas, atau kata kuncinya belum tepat.</x-ui.empty>@endif</div>
@if ($kind->slug === 'hutang')
    <x-ui.dialog id="bayar" title="Bayar beberapa tagihan" :action="route('bills.pay')" button="Ajukan pembayaran" :danger="false" width="max-w-[720px]" :open="$errors->hasAny(['tagihan', 'rekening', 'tanggal_bayar'])">
        Satu pembayaran dibuat untuk tiap pemasok, lalu diajukan untuk disetujui.
        <x-slot:fields>
            <div class="grid gap-4 sm:grid-cols-2"><x-ui.field label="Dari rekening" name="rekening" :options="$banks" required /><x-ui.field label="Tanggal bayar" name="tanggal_bayar" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
            @error('tagihan')<p class="font-semibold text-merah-700">{{ $message }}</p>@enderror
            <div class="max-h-[320px] overflow-y-auto rounded-[10px] border border-abu-200">
                @foreach ($bills->rows as $b)
                    <label class="flex cursor-pointer items-center gap-3 border-b border-abu-200 px-4 py-2.5 last:border-0 hover:bg-abu-50"><input type="checkbox" name="tagihan[]" value="{{ $b->id }}" class="kotak" @checked(in_array($b->id, old('tagihan', [])))>
                        <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $b->party }}</span><span class="block text-xs/[18px] {{ $b->late ? 'text-merah-700' : 'text-abu-600' }}">{{ $b->number }}, jatuh tempo {{ tanggal($b->due) }}</span></span><span class="font-semibold">{{ rupiah($b->rest) }}</span></label>
                @endforeach
            </div>
        </x-slot:fields>
    </x-ui.dialog>
@else
    <x-ui.dialog id="ingatkan" title="Kirim pengingat" :action="route('bills.remind')" button="Kirim email" :danger="false" width="max-w-[560px]" :open="$errors->has('pelanggan')">
        Email berisi daftar faktur yang lewat jatuh tempo.
        <x-slot:fields>
            @error('pelanggan')<p class="font-semibold text-merah-700">{{ $message }}</p>@enderror
            <div class="max-h-[320px] overflow-y-auto rounded-[10px] border border-abu-200">
                @foreach ($customers as $c)
                    <label class="flex items-center gap-3 border-b border-abu-200 px-4 py-2.5 last:border-0 {{ $c->email ? 'cursor-pointer hover:bg-abu-50' : '' }}"><input type="checkbox" name="pelanggan[]" value="{{ $c->name }}" class="kotak disabled:opacity-40" @checked($c->email) @disabled(! $c->email)>
                        <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $c->name }}</span><span class="block text-xs/[18px] text-abu-600">{{ $c->email ?? 'Belum punya alamat email' }}</span></span><span class="font-semibold">{{ rupiah($c->total) }}</span></label>
                @endforeach
            </div>
        </x-slot:fields>
    </x-ui.dialog>
@endif
@endsection
