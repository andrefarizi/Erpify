@props(['doc', 'row'])
<dialog id="batal" class="m-auto w-full max-w-[460px] rounded-2xl p-6" @error('void_reason') data-open @enderror>
    <form method="post" action="{{ route('documents.transition', [$doc->type, $row->id, 'batalkan']) }}" class="space-y-5">
        @csrf
        <div><h2>Batalkan {{ $doc->one }} ini?</h2><p class="mt-2 text-abu-600">{{ $doc->void }} Dokumen tetap tersimpan dengan status Batal.</p></div>
        <x-ui.field label="Alasan pembatalan" name="void_reason" placeholder="Contoh: barang salah kirim" maxlength="500" required />
        <div class="flex justify-end gap-2"><button type="button" class="tombol-putih" data-close>Kembali</button><button class="tombol-merah">Batalkan {{ $doc->one }}</button></div>
    </form>
</dialog>
