@php($home = [['Ringkasan', route('home'), '/'], ['Persetujuan', route('approvals'), 'persetujuan'], ['Notifikasi', route('notifications'), 'notifikasi']])
@php($atHome = request()->is('/', 'persetujuan', 'notifikasi'))
<aside id="menu" class="tak-cetak hidden w-full shrink-0 border-r border-abu-200 bg-white lg:sticky lg:top-0 lg:block lg:h-screen lg:w-62 lg:overflow-y-auto">
    <div class="hidden px-5 pt-5 lg:block"><x-ui.logo /></div>
    <a href="{{ route('branch') }}" class="m-4 mt-5 mb-5 flex h-[50px] items-center gap-2 rounded-[10px] bg-abu-50 pr-3 pl-3 hover:bg-abu-100">
        <span class="min-w-0 flex-1"><span class="block truncate text-xs/[18px] font-semibold">{{ session('company') }}</span><span class="block text-[11px]/4 text-abu-600">Cabang {{ session('branch') }}</span></span>
        <x-ui.icon name="chevron-down" />
    </a>
    <nav class="px-3 pb-6" aria-label="Menu utama">
        <a href="{{ route('home') }}" class="menu-modul {{ $atHome ? 'menu-buka' : '' }}"><x-ui.icon name="home" class="size-5 {{ $atHome ? 'text-brand-600' : '' }}" />Beranda</a>
        @if ($atHome)
            @foreach ($home as [$text, $url, $match])<a href="{{ $url }}" @if (request()->is($match)) aria-current="page" @endif class="menu-isi">{{ $text }}</a>@endforeach
        @endif
        @foreach ($modules as $slug => $module)
            <a href="{{ route('modules.show', $slug) }}" class="menu-modul {{ $module->open ? 'menu-buka' : '' }}"><x-ui.icon :name="$module->icon" class="size-5 {{ $module->open ? 'text-brand-600' : '' }}" />{{ $module->title }}</a>
            @if ($module->open)
                @foreach ($module->items as $item)<a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif class="menu-isi">{{ $item['text'] }}</a>@endforeach
            @endif
        @endforeach
        <a href="{{ route('modules') }}" @if (request()->is('modul')) aria-current="page" @endif class="menu-modul"><x-ui.icon name="layout-grid" class="size-5" />Semua modul</a>
    </nav>
</aside>
