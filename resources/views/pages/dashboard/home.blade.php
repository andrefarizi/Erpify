@extends('layouts.app')
@section('title', 'Ringkasan')
@section('main')
<x-ui.head title="Ringkasan" :sub="$summary->date()">
    @if ($documents->isNotEmpty())<button type="button" class="tombol-utama" data-dialog="buat"><x-ui.icon name="plus" />Buat dokumen</button>@endif
</x-ui.head>
<x-bento.grid :tiles="$tiles" />
<dialog id="buat" class="m-auto max-h-[85vh] w-full max-w-[720px] rounded-2xl p-6" aria-labelledby="buat-judul">
    <div class="flex items-center justify-between"><h2 id="buat-judul">Buat dokumen</h2><button type="button" data-close class="grid size-10 place-items-center rounded-[10px] hover:bg-abu-100" aria-label="Tutup"><x-ui.icon name="x" class="size-5" /></button></div>
    <div class="mt-2 gap-x-6 sm:columns-2 md:columns-3">
        @foreach ($documents as $module => $group)
            <section class="mb-5 break-inside-avoid"><h3 class="flex items-center gap-2 font-semibold"><span class="size-2 rounded-[2px] {{ $modules[$module]['color'] }}"></span>{{ $modules[$module]['title'] }}</h3>
                @foreach ($group as $type => $doc)<a href="{{ route('documents.create', $type) }}" class="block py-1.5 text-brand-600 hover:underline">{{ $doc->menu }}</a>@endforeach</section>
        @endforeach
    </div>
</dialog>
@endsection
