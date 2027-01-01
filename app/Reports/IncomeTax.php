<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

final class IncomeTax extends Report
{
    public const CONTROLS = ['bulan', 'cabang'];

    public function blocks(): array
    {
        $rows = DB::table('record_lines as l')->join('records as d', 'd.id', 'l.doc_id')->where('d.type', 'gaji')->where('d.status', '<>', 'void')->whereIn('d.branch_id', $this->scope->branches)->where('d.data->periode', $this->scope->month)->orderBy('l.id')->pluck('l.data')->map(fn ($l) => json_decode($l, true));
        $table = new Table(['Karyawan' => 0, 'Penghasilan bruto>' => 180, 'Tarif>' => 100, 'PPh 21>' => 160]);
        $gross = fn (array $r) => (float) ($r['gaji_pokok'] + $r['tunjangan'] + $r['lembur']);
        foreach ($rows as $r) {
            $table->row([Cell::person($r['karyawan'], $r['jabatan']), $gross($r), $gross($r) > 0 ? angka(round($r['pph21'] / $gross($r) * 100, 2)).'%' : '-', (float) $r['pph21']]);
        }

        return [$table->total(['Total', $rows->sum($gross), null, (float) $rows->sum('pph21')])];
    }
}
