{{-- Perjalanan dokumen: apa yang sudah dibuat dan apa berikutnya --}}
@props(['chain', 'current'])
<ol class="kartu tak-cetak flex gap-10 overflow-x-auto px-5 py-4">
    @foreach ($chain as $type => $docs)
        @php($step = App\Support\Modules::documents()[$type])
        @php($here = $type === $current)
        <li class="shrink-0">
            <p class="flex items-center gap-2 font-semibold {{ $here ? 'text-brand-600' : ($docs->isEmpty() ? 'text-abu-500' : '') }}">
                <span class="grid size-5 place-items-center rounded-full {{ $docs->isEmpty() ? 'border-[1.5px] border-abu-300' : ($here ? 'bg-brand-600 text-white' : 'bg-hijau-50 text-hijau-700') }}">@unless ($docs->isEmpty())<x-ui.icon name="check" class="size-3.5" />@endunless</span>
                {{ $step->title }}
            </p>
            <div class="mt-1 space-y-1 pl-7">
                @forelse ($docs as $d)
                    <a href="{{ route('documents.show', [$type, $d->id]) }}" class="block hover:text-brand-600"><x-document.number :color="$step->color" :value="$d->number" /></a>
                @empty
                    <span class="text-abu-500">Belum dibuat</span>
                @endforelse
            </div>
        </li>
    @endforeach
</ol>
