{{-- Siapa yang mengajukan dan memutuskan --}}
@props(['doc', 'row', 'steps'])
@php
    $tones = ['hijau' => 'bg-hijau-50 text-hijau-700', 'merah' => 'bg-merah-50 text-merah-700', 'kuning' => 'bg-kuning-50 text-kuning-700', 'abu' => 'bg-abu-100 text-abu-600'];
@endphp
<section class="kartu p-5">
    <h2 class="flex h-9 items-center">Persetujuan</h2>
    <ol class="mt-3 space-y-3">
        @foreach ($steps as $s)
            <li class="flex gap-3"><span class="grid size-7 shrink-0 place-items-center rounded-full {{ $tones[$s->tone] }}"><x-ui.icon :name="$s->icon" class="size-4" /></span><div class="min-w-0"><p @class(['font-semibold', 'text-abu-600' => $s->tone === 'abu'])>{{ $s->name }}</p><p class="mt-0.5 text-xs/[18px] text-abu-600">{{ $s->text }}</p></div></li>
        @endforeach
    </ol>
</section>
@if (in_array($row->status, ['approved', 'posted'], true))@can($doc->ability('void'))<button type="button" data-dialog="batal" class="tombol-teks w-full text-merah-700!">Batalkan {{ $doc->one }}</button>@endcan @endif
@if ($row->status === 'draft' && ! $row->number)@can($doc->ability('create'))<form method="post" action="{{ route('documents.destroy', [$doc->type, $row->id]) }}">@csrf @method('delete')<button class="tombol-teks w-full text-merah-700!">Hapus draf</button></form>@endcan @endif
