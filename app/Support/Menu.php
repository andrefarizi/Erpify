<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Menu samping dan daftar modul, hanya berisi yang boleh dibuka pengguna. */
final class Menu
{
    /** Hak akses halaman yang bukan daftar dokumen atau data induk. */
    private const PAGES = [
        'perbandingan-harga' => 'pembelian.view', 'stok' => 'stock.view', 'kartu-stok' => 'stock.view', 'kedaluwarsa' => 'stock.view',
        'prospek' => 'penjualan.view', 'kasir' => 'kasir.create', 'jurnal' => 'journals.view', 'hutang' => 'keuangan.view', 'piutang' => 'keuangan.view', 'kas-bank' => 'keuangan.view',
        'rekonsiliasi' => 'keuangan.view', 'laporan' => 'journals.view', 'kehadiran' => 'sdm.view', 'penggajian' => 'sdm.view', 'penilaian' => 'sdm.view',
        'perusahaan' => 'users.manage', 'pengguna' => 'users.manage', 'hak-akses' => 'users.manage', 'alur-persetujuan' => 'users.manage',
        'nomor-dokumen' => 'users.manage', 'riwayat' => 'audit_logs.view',
    ];

    /** @return array<string, object{title: string, icon: string, about: string, pinned: bool, open: bool, items: array}> */
    public static function modules(Request $request): array
    {
        $out = [];
        foreach (Modules::all() as $slug => $module) {
            $items = self::items($module['menu'], $request);
            if ($items) {
                $out[$slug] = (object) [
                    'title' => $module['title'], 'icon' => $module['icon'], 'about' => $module['about'], 'color' => $module['color'], 'pinned' => $module['pinned'] ?? false,
                    'compact' => $module['compact'] ?? false, 'open' => $request->is("modul/$slug") || in_array(true, array_column($items, 'active'), true), 'items' => $items,
                ];
            }
        }

        return $out;
    }

    /** Menu samping: modul yang disematkan, ditambah modul yang sedang dibuka supaya posisinya jelas. */
    public static function sidebar(Request $request): array
    {
        $modules = self::modules($request);

        return array_filter($modules, fn ($m) => $m->open && ! $m->pinned) + array_filter($modules, fn ($m) => $m->pinned);
    }

    /** @param array<string, string> $menu tulisan => alamat, diikuti alamat lain yang ikut menyalakan menu ini */
    private static function items(array $menu, Request $request): array
    {
        $items = [];
        foreach ($menu as $text => $paths) {
            $paths = explode(' ', $paths);
            if (Gate::allows(self::ability($paths[0]))) {
                $items[] = ['text' => $text, 'url' => url($paths[0]), 'active' => $request->is(...$paths, ...array_map(fn ($p) => "$p/*", $paths))];
            }
        }

        return $items;
    }

    private static function ability(string $path): string
    {
        [$kind, $type] = explode('/', $path) + [1 => ''];

        return match ($kind) {
            'dokumen' => Modules::documents()[$type]->ability('view'),
            'data' => Modules::masters()[$type]->ability('view'),
            default => self::PAGES[$path],
        };
    }
}
