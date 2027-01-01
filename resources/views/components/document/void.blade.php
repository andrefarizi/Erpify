@props(['doc', 'row'])
<x-ui.dialog id="batal" :title="'Batalkan '.$doc->one.' ini?'" :action="route('documents.transition', [$doc->type, $row->id, 'batalkan'])" :button="'Batalkan '.$doc->one" :open="$errors->has('void_reason')">
    {{ $doc->config['void'] ?? 'Nomornya tidak dipakai lagi.' }} Dokumen tetap tersimpan dengan status Batal.
    <x-slot:fields><x-ui.field label="Alasan pembatalan" name="void_reason" placeholder="Contoh: barang salah kirim" maxlength="500" required /></x-slot:fields>
</x-ui.dialog>
