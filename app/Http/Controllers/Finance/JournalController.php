<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Support\Cell;
use App\Support\Period;
use App\Support\Table;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Semua jurnal di buku besar, baik yang dibuat dokumen maupun yang ditulis tangan. */
class JournalController extends Controller
{
    private const MANUAL = "exists (select from records r where j.source_type = 'records' and r.id = j.source_id and r.type = 'jurnal-umum')";

    public function index(Request $request): View
    {
        Gate::authorize('journals.view');
        [$from, $until] = Period::month();
        $month = (string) $request->query('bulan', substr($from, 0, 7));
        $months = DB::table('journal_entries')->where('branch_id', session('branch_id'))->selectRaw("distinct to_char(entry_date, 'YYYY-MM') as m")->orderByDesc('m')->pluck('m')->mapWithKeys(fn ($m) => [$m => tanggal("$m-01", 'F Y')])->all();
        $query = DB::table('journal_entries as j')->where('j.branch_id', session('branch_id'))->when(isset($months[$month]), fn ($q) => $q->whereRaw("to_char(j.entry_date, 'YYYY-MM') = ?", [$month]))
            ->when($request->string('q')->trim()->value(), fn ($q, $text) => $q->where(fn ($w) => $w->where('j.number', 'ilike', $like = '%'.addcslashes($text, '%_\\').'%')->orWhere('j.description', 'ilike', $like)));
        $counts = (array) (clone $query)->selectRaw('count(*) as "Semua", count(*) filter (where not '.self::MANUAL.') as "Otomatis", count(*) filter (where '.self::MANUAL.') as "Manual"')->first();
        $tab = $request->query('tab');
        $rows = $query->when($tab === 'Otomatis', fn ($q) => $q->whereRaw('not '.self::MANUAL))->when($tab === 'Manual', fn ($q) => $q->whereRaw(self::MANUAL))->orderByDesc('j.entry_date')->orderByDesc('j.id')
            ->selectRaw('j.*, (select sum(debit) from journal_lines where entry_id = j.id) as total, '.self::MANUAL.' as manual')->paginate(8)->withQueryString();
        $table = new Table(['Nomor' => 210, 'Keterangan' => 0, 'Sumber' => 120, 'Tanggal' => 120, 'Debit>' => 130, 'Kredit>' => 130, 'Status' => 120]);
        foreach ($rows as $r) {
            $table->row([Cell::doc($r->number), Cell::bold($r->description), $r->manual ? 'Manual' : 'Otomatis', tanggal($r->entry_date), rupiah($r->total), rupiah($r->total), Cell::stamp('Diposting')], route('journals.show', $r->id));
        }

        return view('pages.finance.journals', compact('rows', 'table', 'counts', 'tab', 'months', 'month'));
    }

    public function show(int $id): View|RedirectResponse
    {
        Gate::authorize('journals.view');
        $entry = DB::table('journal_entries as j')->leftJoin('users as u', 'u.id', 'j.created_by')->where(['j.id' => $id, 'j.branch_id' => session('branch_id')])->first(['j.*', 'u.name as author']) ?? abort(404);
        $source = source_documents([$entry])["$entry->source_type:$entry->source_id"] ?? null;
        if (($source['type'] ?? null) === 'jurnal-umum' && $source['number'] === $entry->number) {
            return redirect()->route('documents.show', ['jurnal-umum', $source['id']]);
        }
        $lines = DB::table('journal_lines as l')->join('accounts as a', 'a.id', 'l.account_id')->where('l.entry_id', $id)->orderBy('l.id')->get(['a.code', 'a.name', 'l.debit', 'l.credit']);
        $table = new Table(['Akun' => 0, 'Debit>' => 180, 'Kredit>' => 180]);
        foreach ($lines as $l) {
            $table->row([Cell::link("$l->code $l->name", route('reports.show', ['buku-besar', 'akun' => $l->code, 'bulan' => substr($entry->entry_date, 0, 7)])), $l->debit > 0 ? (float) $l->debit : null, $l->credit > 0 ? (float) $l->credit : null]);
        }
        $table->total(['Total', (float) $lines->sum('debit'), (float) $lines->sum('credit')]);

        return view('pages.finance.journal', compact('entry', 'table', 'source'));
    }
}
