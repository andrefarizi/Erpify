@extends('layouts.app')
@section('title', 'Perusahaan')
@section('main')
<form method="post" action="{{ route('company') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf @method('put')
    <x-ui.head title="Perusahaan" sub="Muncul di kop surat, faktur, dan laporan">@if ($tab === 'profil')<button class="tombol-utama">Simpan perubahan</button>@endif</x-ui.head>
    <x-ui.tabs :items="[['Profil', route('company'), $tab === 'profil'], ['Cabang '.$branches, route('masters.index', 'cabang'), false], ['Langganan', route('company', ['tab' => 'langganan']), $tab === 'langganan']]" />
    @if ($tab === 'langganan')
        <section class="kartu p-5">
            <h2 class="flex h-9 items-center">Dipasang di server sendiri</h2>
            <p class="text-abu-600">Tidak ada biaya langganan dan tidak ada batas pengguna. Pemakaian saat ini:</p>
            <dl class="mt-4 grid gap-4 sm:grid-cols-4">@foreach ($usage as $label => $n)<div><dt class="text-xs/[18px] text-abu-600">{{ $label }}</dt><dd class="text-2xl/8 font-bold">{{ angka($n) }}</dd></div>@endforeach</dl>
        </section>
    @else
        <section class="kartu p-5">
            <h2 class="flex h-9 items-center">Identitas</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.field label="Nama perusahaan" name="name" :value="$company->name" maxlength="150" required />
                <x-ui.field label="NPWP" name="npwp" :value="$company->npwp" maxlength="30" />
                <x-ui.field label="Bidang usaha" name="bidang_usaha" :value="$data['bidang_usaha'] ?? null" :options="array_combine($kinds = ['Grosir sembako dan kopi', 'Grosir bahan makanan', 'Ritel', 'Distribusi', 'Produksi makanan', 'Jasa'], $kinds)" />
                <x-ui.field label="Alamat" name="alamat" :value="$data['alamat'] ?? null" maxlength="200" />
                <x-ui.field label="Telepon" name="telepon" :value="$data['telepon'] ?? null" icon="phone" maxlength="30" />
                <x-ui.field label="Email" name="email" type="email" :value="$data['email'] ?? null" icon="mail" maxlength="150" />
            </div>
        </section>
        <section class="kartu p-5">
            <h2 class="flex h-9 items-center">Pembukuan</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.field label="Awal tahun buku" name="awal_tahun" :value="$data['awal_tahun'] ?? '1 Januari'" :options="array_combine($m = ['1 Januari', '1 April', '1 Juli', '1 Oktober'], $m)" />
                <x-ui.field label="Buku ditutup sampai" name="ditutup" :value="$company->books_closed_until ? tanggal($company->books_closed_until, 'j F Y') : 'Belum pernah ditutup'" icon="lock" readonly />
                <x-ui.field label="Zona waktu" name="zona" :value="$data['zona'] ?? 'WIB, Jakarta'" :options="array_combine($z = ['WIB, Jakarta', 'WITA, Makassar', 'WIT, Jayapura'], $z)" />
            </div>
        </section>
        <section class="kartu p-5">
            <h2 class="flex h-9 items-center">Logo</h2>
            <div class="mt-3 flex flex-wrap items-center gap-5 pb-1">
                <span class="grid size-[88px] place-items-center rounded-[10px] border border-abu-200 bg-white"><x-ui.company-logo class="max-h-16 max-w-16" /></span>
                <label class="tombol-putih cursor-pointer focus-within:outline-2 focus-within:outline-brand-600"><x-ui.icon name="upload" /><span data-file-name>Ganti logo</span><input type="file" name="logo" accept=".png,.svg" class="sr-only"></label>
                <span class="text-xs/[18px] text-abu-600">PNG atau SVG, latar transparan, minimal 200 x 200</span>
            </div>
            @error('logo')<p class="mt-2 font-semibold text-merah-700" role="alert">{{ $message }}</p>@enderror
        </section>
    @endif
</form>
@endsection
