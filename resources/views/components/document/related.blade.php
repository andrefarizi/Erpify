@props(['doc', 'chain'])
<section class="kartu p-5">
    <h2 class="flex h-9 items-center">Dokumen terkait</h2>
    <div class="mt-3 overflow-x-auto"><table class="tabel min-w-[720px] table-fixed">
        <colgroup><col style="width: 220px"><col><col style="width: 140px"><col style="width: 140px"></colgroup>
        <thead><tr><th>Dokumen</th><th>Jenis</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
            @foreach (array_filter($doc->chain, fn ($type) => $type !== $doc->type) as $name => $type)
                @forelse ($type ? ($chain[$type] ?? []) : [] as $d)
                    @php($other = App\Support\Modules::documents()[$type])
                    <tr><td><a href="{{ route('documents.show', [$type, $d->id]) }}" class="hover:text-brand-600"><x-document.number :color="$other->color" :value="$d->number" /></a></td><td class="font-semibold">{{ $name }}</td><td>{{ tanggal($d->doc_date) }}</td><td><x-ui.stamp :status="$d->status" :label="$d->stage ?? $other->labels[$d->status]" /></td></tr>
                @empty
                    <tr><td class="text-abu-500">Belum ada</td><td class="font-semibold">{{ $name }}</td><td>-</td><td><x-ui.stamp label="Belum dibuat" /></td></tr>
                @endforelse
            @endforeach
        </tbody>
    </table></div>
</section>
