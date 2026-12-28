@props(['doc', 'history'])
<section class="kartu p-5">
    <h2 class="mb-3">Riwayat</h2>
    <ol class="space-y-3">
        @foreach ($history as $h)
            <li><p class="font-semibold">{{ $h->name ?? 'Sistem' }}</p><p class="text-xs text-abu-600">{{ $loop->first ? 'Membuat dokumen' : 'Status menjadi '.lcfirst($doc->labels[$h->status]) }}, {{ tanggal($h->created_at, 'j M Y H.i') }}</p></li>
        @endforeach
    </ol>
</section>
