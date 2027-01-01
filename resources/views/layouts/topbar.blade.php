<header class="tak-cetak flex h-(--bilah) items-center gap-2 border-b border-abu-200 bg-white px-4 lg:px-8">
    <button type="button" data-menu class="grid size-10 place-items-center rounded-[10px] lg:hidden" aria-label="Buka menu" aria-expanded="false" aria-controls="menu"><x-ui.icon name="menu-2" class="size-6" /></button>
    <span class="lg:hidden"><x-ui.logo /></span>
    <form action="{{ route('search') }}" class="relative hidden w-[400px] md:block" role="search">
        <x-ui.icon name="search" class="pointer-events-none absolute top-[9px] left-3 size-[18px] text-abu-500" />
        <input type="search" name="q" value="{{ request()->is('cari') ? request('q') : '' }}" class="isian h-9 border-abu-200 pl-[38px]" placeholder="Cari nomor dokumen, produk, atau pelanggan" aria-label="Cari di semua modul">
    </form>
    <span class="flex-1"></span>
    <a href="{{ route('search') }}" class="grid size-10 place-items-center rounded-[10px] md:hidden" aria-label="Cari"><x-ui.icon name="search" class="size-5" /></a>
    <a href="{{ route('notifications') }}" class="grid size-10 place-items-center rounded-[10px] hover:bg-abu-50" aria-label="Notifikasi"><x-ui.icon name="bell" class="size-5" /></a>
    <details data-popup class="relative">
        <summary class="flex h-10 items-center gap-2.5 rounded-[10px] pl-1 hover:bg-abu-50"><x-ui.avatar :name="auth()->user()->name" /><span class="hidden font-semibold sm:block">{{ auth()->user()->name }}</span><x-ui.icon name="chevron-down" class="size-4" /></summary>
        <div class="kartu absolute right-0 z-20 mt-1 w-56 p-2">
            <a href="{{ route('profile') }}" class="menu-modul"><x-ui.icon name="user" />Profil</a>
            <a href="{{ route('branch') }}" class="menu-modul"><x-ui.icon name="refresh" />Ganti cabang</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="menu-modul w-full"><x-ui.icon name="logout" />Keluar</button></form>
        </div>
    </details>
</header>
