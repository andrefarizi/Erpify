<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\DocumentType;
use App\Http\Controllers\Controller;
use App\Summaries\Summary;
use App\Support\Modules;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $home = Summary::for('home');

        return view('pages.dashboard.home', [
            'summary' => $home, 'tiles' => $home->tiles(), 'modules' => Modules::all(),
            'documents' => collect(Modules::documents())->filter(fn (DocumentType $d) => ! isset($d->config['page']) && Gate::allows($d->ability('create')))->groupBy('module', true),
        ]);
    }
}
