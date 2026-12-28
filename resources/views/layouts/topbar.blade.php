<header class="tak-cetak flex h-16 items-center gap-3 border-b border-abu-200 bg-white px-4 lg:px-8">
    <button type="button" data-menu class="tombol px-2 lg:hidden" aria-label="Buka menu" aria-expanded="false" aria-controls="menu"><x-ui.icon name="menu-2" class="size-6" /></button>
    <span class="lg:hidden"><x-ui.logo /></span>
    <form action="{{ route('search') }}" class="relative hidden w-full max-w-sm md:block" role="search">
        <x-ui.icon name="search" class="pointer-events-none absolute top-[11px] left-3 size-[18px] text-abu-500" />
        <input type="search" name="q" value="{{ request()->is('cari') ? request('q') : '' }}" class="isian pl-10" placeholder="Cari nomor dokumen, produk, atau pelanggan" aria-label="Cari di semua modul">
    </form>
    <span class="flex-1"></span>
    <a href="{{ route('search') }}" class="tombol-teks px-2 md:hidden" aria-label="Cari"><x-ui.icon name="search" class="size-5" /></a>
    <span class="hidden font-semibold sm:block">{{ auth()->user()->name }}</span>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="tombol-teks px-2" aria-label="Keluar" title="Keluar"><x-ui.icon name="logout" class="size-5" /></button></form>
</header>
