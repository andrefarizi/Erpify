<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\Inbox;
use App\Http\Controllers\Controller;
use App\Summaries\Modules;
use App\Summaries\Summary;
use App\Support\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(Request $request, Inbox $inbox, Modules $modules): View
    {
        return view('pages.dashboard.modules', ['tiles' => $modules->tiles(Menu::modules($request), $inbox->waiting($request->user()->id))]);
    }

    public function show(Request $request, string $module): View
    {
        $menu = Menu::modules($request)[$module] ?? abort(403);
        // Angka ringkasan mencakup semua dokumen modul. Yang hanya boleh sebagian mendapat daftar menunya saja.
        $allowed = Gate::allows(match ($module) {
            'data-induk' => 'master_data.view', 'pengaturan' => 'users.manage', default => "$module.view"
        });

        return view('pages.dashboard.module', ['menu' => $menu, 'summary' => $allowed ? Summary::for($module) : null]);
    }
}
