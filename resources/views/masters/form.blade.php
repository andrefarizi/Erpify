@extends('layouts.app')
@section('title', ($row ? 'Ubah ' : 'Tambah ').$master['one'])
@section('main')
<form method="post" action="{{ $row ? route('masters.update', [$type, $row->id]) : route('masters.store', $type) }}" class="space-y-6">
    @csrf
    @if ($row)@method('put')@endif
    <x-head :title="($row ? 'Ubah ' : 'Tambah ').$master['one']" :back="route('masters.index', $type)" :back-label="$master['title']"><button class="tombol-utama">Simpan {{ $master['one'] }}</button></x-head>
    <div class="kartu grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($master['fields'] as $name => $f)
            @if ($f[1] === 'checkbox')
                <label class="flex items-center gap-2 self-end pb-2.5"><input type="checkbox" name="{{ $name }}" value="1" class="size-4 accent-brand-600" @checked(old('_token') ? old($name) : ($row->$name ?? true))>{{ $f[0] }}</label>
            @elseif ($f[1] === 'select')
                <x-field :label="$f[0]" :name="$name" :options="$f[3]" :value="$row->$name ?? null" required />
            @else
                <x-field :label="$f[0]" :name="$name" :type="$f[1]" step="any" :value="$f[1] === 'number' ? ($row->$name ?? 0) + 0 : ($row->$name ?? null)" :required="str_contains($f[2], 'required')" />
            @endif
        @endforeach
        @if ($type === 'produk' && ! $row)<x-field label="Satuan dasar" name="unit_id" :options="$units" hint="Stok dihitung dalam satuan ini dan tidak bisa diganti." required />@endif
    </div>
</form>
@if ($type === 'produk' && $row)
    <section class="kartu space-y-4 p-5">
        <h2>Satuan</h2>
        <table class="tabel max-w-lg"><thead><tr><th>Satuan</th><th class="angka">Isi</th></tr></thead><tbody>@foreach ($productUnits as $u)<tr><td class="font-semibold">{{ $u->name }}</td><td class="angka">{{ $u->factor == 1 ? 'Satuan dasar' : angka($u->factor) }}</td></tr>@endforeach</tbody></table>
        <form method="post" action="{{ route('products.unit', $row->id) }}" class="flex max-w-lg items-start gap-3">@csrf
            <div class="flex-1"><x-field label="Satuan lain" name="unit_id" :options="$units" required /></div><div class="w-32"><x-field label="Isi" name="factor" type="number" step="any" min="0" required /></div><button class="tombol-putih mt-[22px]">Tambah</button>
        </form>
        <p class="text-xs text-abu-600">Isi yang sudah dipakai tidak bisa diubah. Untuk isi baru, buat satuan baru, misalnya Dus 24.</p>
    </section>
@endif
@endsection
