<?php

namespace App\Documents;

use App\Support\Modules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Dokumen di cabang ini yang menunggu keputusan pengguna. */
final class Inbox
{
    /** @return Collection<int, object> paling lama di atas */
    public function waiting(int $user, ?string $module = null): Collection
    {
        $types = array_filter(Modules::documents($module), fn (DocumentType $d) => $d->flow !== 'direct' && Gate::allows($d->ability('approve')));
        $columns = 'd.id, d.number, d.created_at, (select name from users where id = d.created_by) as author';
        $found = collect();

        $records = array_keys(array_filter($types, fn (DocumentType $d) => $d->isRecord));
        if ($records) {
            $found = DB::table('records as d')->where(['d.branch_id' => session('branch_id'), 'd.status' => 'submitted'])
                ->where('d.created_by', '<>', $user)->whereIn('d.type', $records)
                ->selectRaw("$columns, d.type, d.party, d.amount as total")->orderBy('d.id')->limit(100)->get();
        }
        foreach (array_filter($types, fn (DocumentType $d) => ! $d->isRecord) as $type => $doc) {
            $found = $found->concat(DB::table("$doc->table as d")->where('d.branch_id', session('branch_id'))
                ->when($doc->flow === 'approval', fn ($q) => $q->where('d.status', 'submitted')->where('d.created_by', '<>', $user), fn ($q) => $q->where('d.status', 'draft'))
                ->selectRaw("$columns, {$doc->sqlParty()} as party, {$doc->sqlTotal()} as total")->orderBy('d.id')->limit(100)->get()
                ->each(fn ($d) => $d->type = $type));
        }

        return $found->sortBy('created_at')->values();
    }
}
