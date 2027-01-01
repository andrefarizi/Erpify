<?php

namespace App\Finance;

use App\Support\Period;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Faktur pelanggan atau tagihan pemasok yang belum lunas, dikelompokkan menurut umurnya. */
final class OpenBills
{
    public const BUCKETS = ['Belum jatuh tempo', '1 sampai 30 hari', '31 sampai 60 hari', '61 sampai 90 hari', 'Di atas 90 hari'];

    /** @var Collection<int, object{id: int, number: string, party: string, due: string, rest: float, late: int}> paling dekat jatuh temponya di atas */
    public readonly Collection $rows;

    /** @param 'faktur'|'tagihan-pemasok' $type */
    public function __construct(public readonly string $type)
    {
        $today = Period::today()->toDateString();
        $this->rows = DB::table('records')->where(['type' => $type, 'status' => 'approved', 'branch_id' => session('branch_id')])->whereRaw('amount > paid')
            ->selectRaw("id, number, party, doc_date, data->>'jatuh_tempo' as due, amount - paid as rest, greatest(0, ?::date - left(data->>'jatuh_tempo', 10)::date) as late", [$today])
            ->orderByRaw("data->>'jatuh_tempo' nulls last, id")->get()->each(fn ($r) => $r->rest = (float) $r->rest);
    }

    public function total(): float
    {
        return $this->rows->sum('rest');
    }

    /** @return Collection<int, object> yang sudah lewat jatuh tempo lebih dari sekian hari */
    public function late(int $days = 0): Collection
    {
        return $this->rows->filter(fn ($r) => $r->late > $days);
    }

    /** @return Collection<int, object> yang jatuh tempo mulai hari ini sampai sekian hari ke depan */
    public function dueWithin(int $days): Collection
    {
        $last = Period::today()->addDays($days)->toDateString();

        return $this->rows->filter(fn ($r) => $r->late === 0 && $r->due !== null && $r->due <= $last);
    }

    /** Rata-rata lama pelunasan dalam hari, dari dokumen yang dibayar 90 hari terakhir. */
    public function averageDays(): ?int
    {
        [$payment, $key] = $this->type === 'faktur' ? ['uang-masuk', 'faktur'] : ['pembayaran', 'tagihan'];
        $days = DB::table('records as p')->join('record_lines as l', 'l.doc_id', 'p.id')->join('records as d', fn ($j) => $j->on('d.company_id', 'p.company_id')->whereRaw("d.number = l.data->>'$key'"))
            ->where(['p.type' => $payment, 'p.status' => 'posted', 'p.branch_id' => session('branch_id'), 'd.type' => $this->type])->where('p.doc_date', '>=', Period::today()->subDays(90)->toDateString())->avg(DB::raw('p.doc_date - d.doc_date'));

        return $days === null ? null : (int) round($days);
    }

    /** @return Collection<string, array{count: int, buckets: list<float>, total: float}> mitra => umurnya, paling besar di atas. Di luar $limit besar digabung. */
    public function aging(int $limit, string $others): Collection
    {
        $groups = $this->rows->groupBy('party')->sortByDesc(fn ($g) => $g->sum('rest'));
        $top = $groups->count() > $limit + 1 ? $groups->take($limit)->put($others, $groups->skip($limit)->flatten(1)) : $groups;

        return $top->map(fn ($g) => ['count' => $g->count(), 'buckets' => self::buckets($g), 'total' => $g->sum('rest')]);
    }

    /** @return list<float> */
    public static function buckets(Collection $rows): array
    {
        $out = array_fill(0, 5, 0.0);
        foreach ($rows as $r) {
            $out[$r->late === 0 ? 0 : min(4, intdiv($r->late - 1, 30) + 1)] += $r->rest;
        }

        return $out;
    }
}
