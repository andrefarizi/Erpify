@props(['doc', 'row', 'files'])
<section class="kartu p-5">
    <h2 class="flex h-9 items-center">Lampiran</h2>
    @if (count($files))
        <div class="mt-3 overflow-x-auto"><table class="tabel min-w-[720px] table-fixed">
            <colgroup><col><col style="width: 217px"><col style="width: 139px"><col style="width: 99px"><col style="width: 66px"></colgroup>
            <thead><tr><th>Nama berkas</th><th>Diunggah oleh</th><th>Tanggal</th><th class="angka">Ukuran</th><th></th></tr></thead>
            <tbody>
                @foreach ($files as $f)
                    <tr><td class="truncate font-semibold">{{ $f->name }}</td><td><span class="flex items-center gap-2 font-semibold"><x-ui.avatar :name="$f->author" />{{ $f->author }}</span></td><td>{{ tanggal($f->created_at) }}</td><td class="angka">{{ $f->size >= 1048576 ? angka(round($f->size / 1048576, 1)).' MB' : ceil($f->size / 1024).' KB' }}</td>
                        <td class="py-0!"><a href="{{ route('documents.files.show', [$doc->type, $row->id, $f->id]) }}" aria-label="Unduh {{ $f->name }}" class="grid size-10 place-items-center rounded-[10px] text-abu-600 hover:bg-abu-100"><x-ui.icon name="download" /></a></td></tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
    @can($doc->ability('create'))
        <form method="post" action="{{ route('documents.files.store', [$doc->type, $row->id]) }}" enctype="multipart/form-data" data-drop class="mt-3">@csrf
            <label class="flex h-[126px] cursor-pointer flex-col items-center justify-center rounded-[10px] border border-dashed border-abu-300 text-center focus-within:border-brand-600 hover:bg-abu-50">
                <x-ui.icon name="upload" class="size-[22px]" /><span class="mt-2 font-semibold">Tarik berkas ke sini, atau pilih dari komputer</span><span class="mt-2 text-xs/[18px] text-abu-600">PDF, JPG, atau PNG, paling besar 10 MB</span>
                <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" required>
            </label>
            @error('berkas')<p class="mt-2 text-xs text-merah-700" role="alert">{{ $message }}</p>@enderror
            <noscript><button class="tombol-putih mt-2">Unggah</button></noscript>
        </form>
    @endcan
</section>
