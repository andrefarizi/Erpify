{{-- Tabel riwayat perubahan, dari App\Documents\ChangeLog --}}
@props(['rows'])
<div class="kartu p-2"><div class="overflow-x-auto">
    <table class="tabel min-w-[900px] table-fixed">
        <colgroup><col style="width: 150px"><col style="width: 200px"><col><col style="width: 180px"><col style="width: 180px"></colgroup>
        <thead><tr><th>Waktu</th><th>Pelaku</th><th>Perubahan</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
        <tbody>@foreach ($rows as $r)<tr><td class="text-abu-600">{{ tanggal($r->at, 'j M, H.i') }}</td><td><span class="flex items-center gap-2 font-semibold"><x-ui.avatar :name="$r->who" /><span class="truncate">{{ $r->who }}</span></span></td><td class="font-semibold">{{ $r->what }}</td><td class="truncate text-abu-600">{{ $r->before }}</td><td class="truncate">{{ $r->after }}</td></tr>@endforeach</tbody>
    </table>
</div></div>
