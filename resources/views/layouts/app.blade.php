@extends('layouts.base')
@php
    $modules = App\Support\Menu::sidebar(request());
    $open = array_filter($modules, fn ($m) => $m->open);
    $compact = $open ? reset($open)->compact && ! request()->is('modul/*') : false;
@endphp
@section('body')
<div class="lg:flex {{ $compact ? 'padat' : '' }}">
    @include('layouts.sidebar')
    <div class="min-w-0 flex-1 pb-20 lg:pb-0">
        @include('layouts.topbar')
        <main class="space-y-6 px-4 pt-7 pb-10 lg:px-8">
            @if (session('ok'))<x-ui.alert tone="success" :title="session('ok')" />@endif
            @error('aturan')<x-ui.alert tone="danger" title="Belum bisa dilanjutkan">{{ $message }}</x-ui.alert>@enderror
            @yield('main')
        </main>
    </div>
    @include('layouts.bottom-nav')
</div>
@endsection
