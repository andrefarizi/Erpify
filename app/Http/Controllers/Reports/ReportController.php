<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Reports\GeneralLedger;
use App\Reports\Report;
use App\Reports\Scope;
use App\Support\Engine;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $groups = array_filter(array_map(fn ($reports) => array_filter($reports, fn ($r) => Gate::allows($r[3])), Report::ALL));
        abort_unless($groups, 403);

        return view('pages.reports.index', compact('groups'));
    }

    public function show(Request $request, string $report): View
    {
        [$scope, $report] = $this->report($request, $report);

        return view('pages.reports.show', compact('scope', 'report') + [
            'blocks' => $report->blocks(),
            'accounts' => $report instanceof GeneralLedger ? DB::table('accounts')->orderBy('code')->selectRaw("code, code || ' ' || name as name")->pluck('name', 'code')->all() : null,
        ]);
    }

    public function export(Request $request, string $report): Response
    {
        [$scope, $report] = $this->report($request->merge(['penuh' => 1]), $report);

        return Spreadsheet::download("$report->title ".$scope->label(), $report->export());
    }

    /** Mencocokkan ulang semua mutasi stok dan jurnal dari awal. */
    public function integrity(): View
    {
        Gate::authorize('journals.view');

        return view('pages.reports.integrity', ['report' => Engine::get('integrity')]);
    }

    /** @return array{0: Scope, 1: Report} */
    private function report(Request $request, string $slug): array
    {
        [$class, $title, , $ability] = Report::find($slug) ?? abort(404);
        Gate::authorize($ability);
        $scope = Scope::from($request, $ability);

        return [$scope, new $class($slug, $title, $scope, $request)];
    }
}
