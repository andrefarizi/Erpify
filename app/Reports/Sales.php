<?php

namespace App\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Nilai penjualan bersih tiap baris faktur dan transaksi kasir yang sudah masuk jurnal. */
final class Sales
{
    /** Diskon faktur dibagi rata ke barisnya, lalu PPN dikeluarkan, jadi jumlahnya sama dengan akun Penjualan. */
    public static function lines(Scope $scope, string $from, string $until): Builder
    {
        $total = "(l.data->>'total')::numeric";

        return DB::table('records as d')->join('record_lines as l', 'l.doc_id', 'd.id')->whereIn('d.type', ['faktur', 'transaksi'])->whereIn('d.status', ['approved', 'posted'])->whereIn('d.branch_id', $scope->branches)->whereBetween('d.doc_date', [$from, $until])
            ->whereExists(fn ($q) => $q->from('journal_entries as j')->whereColumn('j.source_id', 'd.id')->where('j.source_type', 'records'))
            ->whereRaw("$total > 0")->selectRaw("d.id, d.party, l.data->>'sku' as sku, l.data->>'barang' as name, l.data->>'satuan' as unit, (l.data->>'jumlah')::numeric as qty, d.amount / 1.11 * $total / sum($total) over (partition by d.id) as net");
    }
}
