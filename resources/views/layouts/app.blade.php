@extends('layouts.base')
@section('body')
<div class="lg:flex">
    @include('layouts.sidebar', ['modules' => App\Support\Menu::sidebar(request())])
    <div class="min-w-0 flex-1 pb-20 lg:pb-0">
        @include('layouts.topbar')
        <main class="mx-auto max-w-[1280px] space-y-6 px-4 py-6 lg:px-8">
            @if (session('ok'))<x-ui.alert tone="success" :title="session('ok')" />@endif
            @error('aturan')<x-ui.alert tone="danger" title="Belum bisa dilanjutkan">{{ $message }}</x-ui.alert>@enderror
            @yield('main')
        </main>
    </div>
    @include('layouts.bottom-nav')
</div>
@endsection
