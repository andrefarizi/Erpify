<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Menu samping dan daftar modul, hanya berisi yang boleh dibuka pengguna. */
final class Menu
{
    /** @return array<string, object{title: string, icon: string, about: string, pinned: bool, open: bool, items: array}> */
    public static function modules(Request $request): array
    {
        $out = [];
        foreach (Modules::all() as $slug => $module) {
            $items = self::items($slug, $module, $request);
            if ($items) {
                $out[$slug] = (object) [
                    'title' => $module['title'], 'icon' => $module['icon'], 'about' => $module['about'], 'pinned' => $module['pinned'] ?? false,
                    'open' => $request->is("modul/$slug") || in_array(true, array_column($items, 'active'), true), 'items' => $items,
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

    private static function items(string $slug, array $module, Request $request): array
    {
        $items = [];
        foreach ($module['links'] ?? [] as [$text, $route, $ability, $pattern]) {
            $items[] = ['text' => $text, 'url' => route($route), 'ability' => $ability, 'active' => $request->is($pattern)];
        }
        foreach (Modules::masters($slug) as $type => $master) {
            $items[] = ['text' => $master->title, 'url' => route('masters.index', $type), 'ability' => $master->ability('view'), 'active' => $request->is("data/$type", "data/$type/*")];
        }
        foreach (Modules::documents($slug) as $type => $doc) {
            $items[] = ['text' => $doc->menu, 'url' => route('documents.index', $type), 'ability' => $doc->ability('view'), 'active' => $request->is("dokumen/$type", "dokumen/$type/*")];
        }

        return array_values(array_filter($items, fn ($i) => Gate::allows($i['ability'])));
    }
}
