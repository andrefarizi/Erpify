<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Modules;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

final class PurchasesByVendor extends Report
{
    public const CONTROLS = ['bulan', 'cabang'];

    public function blocks(): array
    {
        $total = Modules::documents()['pesanan']->sqlTotal();
        $rows = DB::table('purchase_orders as d')->join('partners as p', 'p.id', 'd.vendor_id')->whereIn('d.branch_id', $this->scope->branches)->whereIn('d.status', ['submitted', 'approved', 'posted'])->whereBetween('d.doc_date', [$this->scope->from->toDateString(), $this->scope->until->toDateString()])
            ->leftJoinSub(DB::table('goods_receipts')->where('status', 'posted')->groupBy('po_id')->selectRaw('po_id, max(doc_date) as arrived'), 'g', 'g.po_id', 'd.id')
            ->groupBy('p.id', 'p.name')->orderByRaw("sum($total) desc")->selectRaw("p.id, p.name, count(*) as n, sum($total) as total, count(g.arrived) as arrived, count(*) filter (where g.arrived <= coalesce((d.data->>'perkiraan_tiba')::date, g.arrived)) as ontime, avg(g.arrived - d.doc_date) as days")->get();
        $table = new Table(['Pemasok' => 0, 'Pesanan>' => 100, 'Belanja>' => 170, 'Bagian>' => 90, 'Sudah datang>' => 120, 'Rata-rata tiba>' => 130, 'Tepat waktu' => 180], 45);
        foreach ($rows as $r) {
            $table->row([Cell::link($r->name, route('masters.show', ['pemasok', $r->id])), angka($r->n), (float) $r->total, round($r->total / max(1, $rows->sum('total')) * 100).'%', angka($r->arrived), $r->days === null ? '-' : angka(round($r->days)).' hari', $r->arrived ? Cell::meter(round($r->ontime / $r->arrived * 100).'%') : '-']);
        }

        return [$table->total(['Total', angka($rows->sum('n')), (float) $rows->sum('total'), '100%', angka($rows->sum('arrived')), null, null])];
    }
}
