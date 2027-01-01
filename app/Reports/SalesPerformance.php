<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

/** Penjualan dikelompokkan menurut sales yang memegang pelanggannya. Target bulanan perusahaan dibagi rata ke semua sales. */
final class SalesPerformance extends Report
{
    public const CONTROLS = ['bulan', 'cabang'];

    public function blocks(): array
    {
        $rows = DB::query()->fromSub(Sales::lines($this->scope, $this->scope->from->toDateString(), $this->scope->until->toDateString()), 's')->leftJoin('partners as p', fn ($j) => $j->on('p.name', 's.party')->where('p.is_customer', true))
            ->groupByRaw('1')->orderByRaw('4 desc')->selectRaw("coalesce(p.data->>'sales', 'Tanpa sales') as sales, count(distinct s.party) as customers, count(distinct s.id) as n, sum(s.net) as net")->get();
        $target = (float) (json_decode(DB::table('companies')->value('data'), true)['target_penjualan'] ?? 0) / max(1, $rows->where('sales', '<>', 'Tanpa sales')->count());
        $visits = DB::table('records')->where('type', 'kunjungan-sales')->where('status', 'posted')->whereIn('branch_id', $this->scope->branches)->whereBetween('doc_date', [$this->scope->from->toDateString(), $this->scope->until->toDateString()])->groupByRaw('1')->selectRaw("data->>'sales' as s, count(*) as n")->pluck('n', 's');
        $table = new Table(['Sales' => 0, 'Pelanggan>' => 110, 'Kunjungan>' => 110, 'Transaksi>' => 110, 'Penjualan>' => 160, 'Target>' => 160, 'Pencapaian' => 180]);
        foreach ($rows as $r) {
            $own = $r->sales !== 'Tanpa sales' && $target > 0;
            $table->row([Cell::person($r->sales), angka($r->customers), angka($visits[$r->sales] ?? 0), angka($r->n), (float) $r->net, $own ? $target : null, $own ? Cell::meter(round($r->net / $target * 100).'%') : null]);
        }

        return [$table->total(['Total', angka($rows->sum('customers')), angka($visits->sum()), angka($rows->sum('n')), (float) $rows->sum('net'), $target * $rows->where('sales', '<>', 'Tanpa sales')->count(), null])];
    }
}
