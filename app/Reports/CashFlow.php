<?php

namespace App\Reports;

use App\Support\Table;

final class CashFlow extends Report
{
    private const USAHA = ['customers' => 'Diterima dari pelanggan', 'suppliers' => 'Dibayar ke pemasok', 'payroll' => 'Dibayar untuk gaji', 'other' => 'Dibayar untuk beban lain'];

    private const MODAL = ['assets' => 'Pembelian aset tetap', 'loans' => 'Cicilan pinjaman bank', 'capital' => 'Setoran modal'];

    public function subtitle(): string
    {
        return $this->company().', '.$this->scope->range();
    }

    public function blocks(): array
    {
        $ledger = $this->ledger();
        [$from, $until] = [$this->scope->from->toDateString(), $this->scope->until->toDateString()];
        $flows = [$ledger->cashFlow($from, $until)];
        if ($this->scope->compare) {
            $flows[] = $ledger->cashFlow(...array_map(fn ($d) => $d->toDateString(), $this->scope->previous()));
        }
        $columns = ['' => 0, $this->scope->label().'>' => 180] + ($this->scope->compare ? [$this->scope->label($this->scope->previous()[0]).'>' => 180] : []);
        $labels = ['assets' => $ledger->only('1500', $from, $until) ?? self::MODAL['assets']] + self::MODAL;
        $table = function (string $title, array $rows, string $total) use ($flows, $columns) {
            $table = new Table($columns, 45, $title);
            foreach ($rows as $key => $label) {
                $values = array_map(fn ($f) => $f[$key] ?? 0.0, $flows);
                array_filter($values) && $table->row([$label, ...$values]);
            }

            return $table->total([$total, ...array_map(fn ($f) => array_sum(array_intersect_key($f, $rows)), $flows)]);
        };
        $end = $ledger->cash($until);
        $change = array_sum($flows[0]);

        return [
            $table('Kegiatan usaha', self::USAHA, 'Kas dari kegiatan usaha'),
            $table('Investasi dan pendanaan', $labels, 'Kas untuk investasi dan pendanaan'),
            ['summary' => [['Saldo awal, '.$this->scope->from->translatedFormat('j F'), $end - $change], [$change < 0 ? 'Penurunan kas' : 'Kenaikan kas', $change], ['Saldo akhir, '.$this->scope->until->translatedFormat('j F'), $end]]],
        ];
    }
}
