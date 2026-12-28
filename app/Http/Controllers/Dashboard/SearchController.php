<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\DocumentType;
use App\Http\Controllers\Controller;
use App\Support\MasterType;
use App\Support\Modules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Mencari nomor dokumen, nama, dan kode di semua modul yang boleh dilihat. */
class SearchController extends Controller
{
    private const LIMIT = 10;

    public function __invoke(Request $request): View
    {
        $q = $request->string('q')->trim()->value();
        $like = '%'.addcslashes($q, '%_\\').'%';
        $documents = $masters = collect();

        if (mb_strlen($q) >= 2) {
            $types = array_filter(Modules::documents(), fn (DocumentType $d) => Gate::allows($d->ability('view')));
            $documents = DB::table('records as d')->where('d.branch_id', session('branch_id'))->whereIn('d.type', array_keys(array_filter($types, fn ($d) => $d->isRecord)))
                ->where(fn ($w) => $w->where('d.number', 'ilike', $like)->orWhere('d.party', 'ilike', $like))
                ->orderByDesc('d.id')->limit(self::LIMIT)->get(['d.type', 'd.id', 'd.number', 'd.party', 'd.status', 'd.doc_date']);
            foreach (array_filter($types, fn ($d) => ! $d->isRecord) as $type => $doc) {
                $documents = $documents->concat(DB::table("$doc->table as d")->where('d.branch_id', session('branch_id'))
                    ->where(fn ($w) => $w->where('d.number', 'ilike', $like)->orWhereRaw("{$doc->sqlParty()} ilike ?", [$like]))
                    ->selectRaw("d.id, d.number, {$doc->sqlParty()} as party, d.status, d.doc_date")->orderByDesc('d.id')->limit(self::LIMIT)->get()->each(fn ($d) => $d->type = $type));
            }
            foreach (array_filter(Modules::masters(), fn (MasterType $m) => Gate::allows($m->ability('view'))) as $type => $master) {
                $masters = $masters->concat(DB::table($master->table)->where($master->where())
                    ->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere($master->code, 'ilike', $like))
                    ->orderBy('name')->limit(self::LIMIT)->get(['id', 'name', "$master->code as code"])->each(fn ($m) => $m->type = $type));
            }
        }

        return view('pages.dashboard.search', ['q' => $q, 'documents' => $documents->sortByDesc('doc_date')->take(30), 'masters' => $masters->take(30)]);
    }
}
