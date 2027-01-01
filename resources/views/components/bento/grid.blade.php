{{-- Kotak-kotak ringkasan. $tiles berasal dari App\Summaries. --}}
@props(['tiles'])
<div {{ $attributes->class('grid auto-rows-[minmax(132px,auto)] gap-4 sm:grid-cols-2 xl:auto-rows-[156px] xl:grid-flow-dense xl:grid-cols-4') }}>
    @foreach ($tiles as $tile)
        @continue($tile['type'] === 'action' && ! $tile['href'])
        <x-dynamic-component :component="'bento.'.$tile['type']" :tile="$tile" />
    @endforeach
</div>
