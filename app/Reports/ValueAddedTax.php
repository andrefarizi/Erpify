<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Modules;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

final class ValueAddedTax extends Report
{
    public const CONTROLS = ['bulan', 'cabang'];

    public function blocks(): array
    {
        $table = function (string $title, string $type, string $who, string $paper): array {
            $rows = DB::table('records')->where('type', $type)->whereIn('status', ['approved', 'posted'])->whereIn('branch_id', $this->scope->branches)->whereBetween('doc_date', [$this->scope->from->toDateString(), $this->scope->until->toDateString()])->orderBy('doc_date')->orderBy('id')->get(['id', 'number', 'doc_date', 'party', 'amount', 'data']);
            $table = new Table(['Tanggal' => 120, 'Nomor' => 230, $who => 0, $paper => 210, 'Dasar pengenaan>' => 160, 'PPN>' => 140], 45, $title);
            $sum = [0.0, 0.0];
            foreach ($rows as $r) {
                $net = round($r->amount / 1.11, 2);
                $sum = [$sum[0] + $net, $sum[1] + $r->amount - $net];
                $data = json_decode($r->data, true);
                $table->row([tanggal($r->doc_date), Cell::doc($r->number, Modules::documents()[$type]->color, route('documents.show', [$type, $r->id])), $r->party, $data['faktur_pajak'] ?? $data['faktur_pemasok'] ?? '-', $net, $r->amount - $net]);
            }

            return [$table->total(['Total', null, null, null, ...$sum]), $sum[1]];
        };
        [$out, $a] = $table('PPN keluaran, dari faktur penjualan', 'faktur', 'Pelanggan', 'Faktur pajak');
        [$in, $b] = $table('PPN masukan, dari tagihan pemasok', 'tagihan-pemasok', 'Pemasok', 'Faktur pemasok');

        return [$out, $in, ['summary' => [['PPN keluaran', $a], ['PPN masukan', $b], [$a >= $b ? 'Harus disetor' : 'Lebih bayar', abs($a - $b)]]]];
    }
}
