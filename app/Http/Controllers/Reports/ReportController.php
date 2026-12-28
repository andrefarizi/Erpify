<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function journals(): View
    {
        Gate::authorize('journals.view');
        $rows = DB::table('journal_entries as j')->where('j.branch_id', session('branch_id'))->orderByDesc('j.id')
            ->selectRaw('j.*, (select sum(debit) from journal_lines where entry_id = j.id) as total')->paginate(15);

        return view('pages.reports.journals', compact('rows') + ['sources' => source_documents($rows->items())]);
    }

    public function journal(int $id): View
    {
        Gate::authorize('journals.view');
        $entry = DB::table('journal_entries')->where(['id' => $id, 'branch_id' => session('branch_id')])->first() ?? abort(404);
        $lines = DB::table('journal_lines as l')->join('accounts as a', 'a.id', 'l.account_id')->where('l.entry_id', $id)->orderBy('l.id')->get(['a.code', 'a.name', 'l.debit', 'l.credit']);

        return view('pages.reports.journal', compact('entry', 'lines') + ['source' => source_documents([$entry])["$entry->source_type:$entry->source_id"] ?? null]);
    }

    public function trialBalance(Request $request): View
    {
        Gate::authorize('journals.view');
        $until = $request->validate(['sampai' => 'nullable|date_format:Y-m-d'], attributes: ['sampai' => 'tanggal'])['sampai'] ?? today()->toDateString();
        $rows = DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')
            ->where('j.branch_id', session('branch_id'))->where('j.entry_date', '<=', $until)
            ->groupBy('a.id', 'a.code', 'a.name')->orderBy('a.code')
            ->selectRaw('a.code, a.name, greatest(sum(l.debit - l.credit), 0) as debit, greatest(sum(l.credit - l.debit), 0) as credit')->get();

        return view('pages.reports.trial-balance', compact('rows', 'until'));
    }

    public function audit(Request $request): View
    {
        Gate::authorize('audit_logs.view');
        $rows = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')->orderByDesc('a.id')->select('a.*', 'u.name')->simplePaginate(20);

        return view('pages.reports.audit', compact('rows'));
    }

    /** Dihitung oleh layanan Rust di folder engine. */
    public function stockAging(): View
    {
        Gate::authorize('stock.view');

        return view('pages.reports.stock-aging', ['report' => $this->engine('stock-aging')]);
    }

    public function integrity(): View
    {
        Gate::authorize('journals.view');

        return view('pages.reports.integrity', ['report' => $this->engine('integrity')]);
    }

    private function engine(string $path): ?array
    {
        try {
            return Http::withToken(config('services.engine.token'))->timeout(30)
                ->get(config('services.engine.url')."/$path", ['company_id' => session('company_id'), 'branch_id' => session('branch_id'), 'as_of' => today()->toDateString()])
                ->throw()->json();
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return null;
        }
    }
}
