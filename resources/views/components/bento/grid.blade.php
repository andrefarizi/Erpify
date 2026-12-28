{{-- Kotak-kotak ringkasan. Ukuran tiap kotak diatur lewat prop size di x-bento.tile. --}}
<div {{ $attributes->class('grid auto-rows-[minmax(140px,auto)] grid-flow-dense grid-cols-2 gap-4 xl:grid-cols-4') }}>{{ $slot }}</div>
