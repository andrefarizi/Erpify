@props(['id', 'title', 'action', 'button', 'open' => false, 'fields' => null, 'danger' => true, 'width' => 'max-w-[460px]'])
<dialog id="{{ $id }}" class="m-auto max-h-[90vh] w-full {{ $width }} rounded-2xl p-6" aria-labelledby="{{ $id }}-judul" @if ($open) data-open @endif>
    <form method="post" action="{{ $action }}" enctype="multipart/form-data">
        @csrf
        <h2 id="{{ $id }}-judul">{{ $title }}</h2><p class="mt-2 text-abu-600">{{ $slot }}</p>
        @if ($fields)<div class="mt-5 space-y-4">{{ $fields }}</div>@endif
        <div class="mt-5 flex justify-end gap-2"><button type="button" class="tombol-putih" data-close>Kembali</button><button class="{{ $danger ? 'tombol-merah' : 'tombol-utama' }}">{{ $button }}</button></div>
    </form>
</dialog>
