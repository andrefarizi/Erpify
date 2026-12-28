<?php

namespace App\Support;

use App\Documents\DocumentType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Angka untuk halaman ringkasan satu modul di cabang yang sedang dibuka. */
final class ModuleSummary
{
    private const MONTHS = 6;

    /** @var array<string, DocumentType> */
    public readonly array $documents;

    /** @var Collection<int, object{type: string, status: string, month: string, n: int}> */
    private readonly Collection $counts;

    public function __construct(public readonly string $module)
    {
        $this->documents = array_filter(Modules::documents($module), fn (DocumentType $d) => Gate::allows($d->ability('view')));
        $this->counts = collect($this->tables())->flatMap(fn ($types, $table) => DB::table($table)->where('branch_id', session('branch_id'))
            ->when($table === 'records', fn ($q) => $q->whereIn('type', $types))
            ->selectRaw(($table === 'records' ? 'type' : "'$types[0]' as type").", status, to_char(doc_date, 'YYYY-MM') as month, count(*) as n")
            ->groupByRaw('1, 2, 3')->get());
    }

    public function count(array $statuses, ?string $type = null): int
    {
        return $this->counts->whereIn('status', $statuses)->when($type, fn ($c) => $c->where('type', $type))->sum('n');
    }

    /** Jumlah dokumen enam bulan terakhir, bulan => jumlah. Yang batal tidak dihitung. */
    public function months(): array
    {
        $found = $this->counts->where('status', '<>', 'void')->groupBy('month')->map->sum('n');
        $out = [];
        for ($i = self::MONTHS - 1; $i >= 0; $i--) {
            $month = today()->startOfMonth()->subMonths($i);
            $out[$month->translatedFormat('M')] = $found[$month->format('Y-m')] ?? 0;
        }

        return $out;
    }

    /** Dokumen yang terakhir dibuat. */
    public function latest(int $limit = 4): Collection
    {
        return collect($this->tables())->flatMap(fn ($types, $table) => DB::table("$table as d")->where('d.branch_id', session('branch_id'))
            ->when($table === 'records', fn ($q) => $q->whereIn('d.type', $types))
            ->selectRaw(($table === 'records' ? 'd.type' : "'$types[0]' as type").", d.id, d.number, d.status, d.created_at, {$this->documents[$types[0]]->sqlParty()} as party")
            ->orderByDesc('d.id')->limit($limit)->get())->sortByDesc('created_at')->take($limit)->values();
    }

    /** Data induk milik modul ini, jenis => jumlah. */
    public function masters(): array
    {
        return array_map(fn (MasterType $m) => DB::table($m->table)->where($m->where())->count(), array_filter(Modules::masters($this->module), fn (MasterType $m) => Gate::allows($m->ability('view'))));
    }

    /** @return array<string, list<string>> tabel => jenis dokumen di tabel itu */
    private function tables(): array
    {
        $out = [];
        foreach ($this->documents as $type => $doc) {
            $out[$doc->table][] = $type;
        }

        return $out;
    }
}
