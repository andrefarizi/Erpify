<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\Inbox;
use App\Http\Controllers\Controller;
use App\Support\Menu;
use App\Support\Modules;
use App\Support\ModuleSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(Request $request, Inbox $inbox): View
    {
        return view('pages.dashboard.modules', [
            'modules' => Menu::modules($request),
            'waiting' => $inbox->waiting($request->user()->id)->countBy(fn ($d) => Modules::documents()[$d->type]->module),
        ]);
    }

    public function show(Request $request, Inbox $inbox, string $module): View
    {
        return view('pages.dashboard.module', [
            'module' => Menu::modules($request)[$module] ?? abort(403),
            'summary' => new ModuleSummary($module),
            'waiting' => $inbox->waiting($request->user()->id, $module),
        ]);
    }
}
