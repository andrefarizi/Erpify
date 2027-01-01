@extends('layouts.app')
@section('title', 'Alur '.$doc->one)
@section('main')
<form method="post" action="{{ route('flows.update', $doc->type) }}" class="space-y-6" data-flow>
    @csrf @method('put')
    <input type="hidden" name="steps">
    <script type="application/json" data-steps>{!! json_encode($steps, JSON_HEX_TAG) !!}</script>
    <x-ui.head :title="'Alur '.Str::lower($doc->title)" :back="route('flows')" back-label="Alur persetujuan" :sub="'Berlaku untuk '.$doc->one.' baru setelah disimpan'">
        <button type="button" data-dialog="contoh" class="tombol-putih">Coba dengan contoh</button><button class="tombol-utama">Simpan alur</button>
    </x-ui.head>
    <div class="grid items-start gap-8 xl:grid-cols-[1fr_300px]">
        <div class="rounded-[10px] bg-abu-50 px-4 py-8">
            <ol class="mx-auto flex max-w-[460px] flex-col" data-canvas>
                <li class="langkah"><span class="bg-brand-50 text-brand-600"><x-ui.icon name="send" class="size-5" /></span><div><p class="font-semibold">{{ ucfirst($doc->one) }} diajukan</p><p class="text-xs/[18px] text-abu-600">Oleh siapa pun yang boleh membuat {{ $doc->one }}</p></div><x-ui.icon name="dots" class="ml-auto size-[18px]" /></li>
                <li class="langkah" data-end><span class="bg-hijau-50 text-hijau-700"><x-ui.icon name="check" class="size-5" /></span><div><p class="font-semibold">{{ ucfirst($doc->one) }} disetujui</p><p class="text-xs/[18px] text-abu-600">{{ $doc->next['text'] ? Str::limit($doc->next['text'], 60) : 'Bisa dilanjutkan ke langkah berikutnya' }}</p></div><x-ui.icon name="dots" class="ml-auto size-[18px]" /></li>
            </ol>
            <div class="mt-4 flex justify-center"><button type="button" data-add-step class="tombol-putih"><x-ui.icon name="plus" />Tambah langkah</button></div>
            <template data-person><x-ui.icon name="user" class="size-5" /></template><template data-filter><x-ui.icon name="filter" class="size-5" /></template><template data-dots><x-ui.icon name="dots" /></template>
        </div>
        <section class="kartu p-5" data-panel hidden>
            <h2 class="flex h-9 items-center">Langkah terpilih</h2>
            <div class="mt-3 space-y-4">
                <x-ui.field label="Yang menyetujui" name="_role" :options="array_combine($roles, array_map(fn ($r) => $r === App\Documents\Approvals::ANYONE ? $r : 'Peran: '.$r, $roles))" />
                <x-ui.field label="Hanya jika" name="_by" :options="['' => 'Semua nilai', 'amount' => 'Nilai di atas'] + ($hasDiscount ? ['diskon' => 'Diskon di atas'] : [])" />
                <div data-min hidden><x-ui.field label="Batas" name="_min" inputmode="decimal" /></div>
                <x-ui.field label="Batas waktu" name="_hours" :options="App\Http\Controllers\Settings\FlowController::HOURS" />
                <x-ui.field label="Jika lewat batas" name="_escalate" :options="['' => 'Ingatkan saja'] + array_combine($rest = array_values(array_diff($roles, [App\Documents\Approvals::ANYONE])), array_map(fn ($r) => 'Ingatkan, lalu teruskan ke '.lcfirst($r), $rest))" />
                <label class="flex items-center gap-2"><input type="checkbox" name="_delegate" class="kotak">Boleh diwakilkan saat cuti</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="_not_self" class="kotak">Pembuat tidak boleh menyetujui</label>
                <button type="button" data-remove-step class="tombol-teks"><x-ui.icon name="trash" />Hapus langkah</button>
            </div>
        </section>
    </div>
</form>
<dialog id="contoh" class="m-auto w-full max-w-[460px] rounded-2xl p-6" aria-labelledby="contoh-judul" data-try>
    <h2 id="contoh-judul">Coba dengan contoh</h2><p class="mt-2 text-abu-600">Isi nilainya untuk melihat siapa saja yang harus menyetujui.</p>
    <div class="mt-5 grid gap-4 {{ $hasDiscount ? 'grid-cols-2' : '' }}"><x-ui.field label="Nilai dokumen" name="_nilai" inputmode="decimal" value="23.909.400" />@if ($hasDiscount)<x-ui.field label="Diskon (%)" name="_diskon" inputmode="decimal" value="12" />@endif</div>
    <ol class="mt-4 space-y-2" data-result aria-live="polite"></ol>
    <div class="mt-5 flex justify-end"><button type="button" class="tombol-putih" data-close>Kembali</button></div>
</dialog>
@endsection
