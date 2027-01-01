{{-- Perjalanan dokumen: apa yang sudah dibuat dan apa berikutnya --}}
@props(['doc', 'row', 'chain'])
@php
    $names = array_keys($doc->chain);
    $here = array_search($doc->type, array_values($doc->chain), true);
@endphp
<ol class="kartu flex overflow-x-auto px-5 py-4">
    @foreach ($doc->chain as $name => $type)
        @php
            $docs = $type ? ($chain[$type] ?? collect()) : collect();
            $current = $loop->index === $here;
            $done = $docs->isNotEmpty() || (! $type && $loop->index > $here && $row->state === 'posted');
        @endphp
        <li class="flex shrink-0">
            @unless ($loop->first)<span class="mt-2.5 h-px w-11 bg-abu-300"></span>@endunless
            <span class="grid size-5 shrink-0 place-items-center rounded-full {{ $current ? 'bg-brand-600' : ($done ? 'bg-hijau-50 text-hijau-700' : 'border-[1.5px] border-abu-300 bg-white') }}">@if ($current)<span class="size-2 rounded-full bg-white"></span>@elseif ($done)<x-ui.icon name="check" class="size-3.5" />@endif</span>
            <div class="ml-2">
                <p class="mt-px text-xs/[18px] font-semibold {{ $current ? 'text-brand-600' : ($done ? '' : 'text-abu-500') }}">{{ $name }}</p>
                @forelse ($docs as $d)
                    @php($step = App\Support\Modules::documents()[$type])
                    <a href="{{ route('documents.show', [$type, $d->id]) }}" class="mt-[7px] block hover:text-brand-600"><x-document.number :color="$step->color" :value="$d->number" /></a>
                @empty
                    <span class="mt-[5px] block text-xs/[18px] text-abu-500">{{ $done ? 'Selesai' : 'Belum dibuat' }}</span>
                @endforelse
            </div>
        </li>
    @endforeach
</ol>
