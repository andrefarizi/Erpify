<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;

/** Laba rugi sebulan, selalu dibandingkan dengan bulan sebelumnya. Tombol Bandingkan periode menambah jumlah sejak Januari. */
final class ProfitLoss extends Report
{
    /** Batas kode akun => judul jumlah di bawahnya. Pendapatan dan beban di luar usaha ada di kelompok terakhir. */
    private const PARTS = [[4000, 4899, 'Penjualan bersih'], [5100, 5199, 'Laba kotor'], [5200, 5799, 'Laba usaha'], [null, null, 'Laba bersih']];

    public function subtitle(): string
    {
        return $this->company().', '.$this->scope->range();
    }

    public function blocks(): array
    {
        $ledger = $this->ledger();
        [$from, $until] = $this->scope->previous();
        $now = $ledger->rollUp($ledger->balances($this->scope->until->toDateString(), $this->scope->from->toDateString()), ['5300']);
        $before = $ledger->rollUp($ledger->balances($until->toDateString(), $from->toDateString()), ['5300']);
        $year = $this->scope->compare ? $ledger->rollUp($ledger->balances($this->scope->until->toDateString(), $this->scope->from->format('Y-01-01')), ['5300']) : null;
        $codes = $now->keys()->merge($before->keys())->merge($year?->keys())->unique()->filter(fn ($c) => (int) $c >= 4000)->sort()->values();
        $table = new Table(['Akun' => 0] + ($year ? ['Sejak Januari '.$this->scope->from->year.'>' => 180] : []) + [$this->scope->label().'>' => 180, $this->scope->label($from).'>' => 180, 'Perubahan>' => 120], 45);
        $sum = [0.0, 0.0, 0.0];
        $done = [];
        foreach (self::PARTS as [$first, $last, $title]) {
            foreach ($codes as $code) {
                if (isset($done[$code]) || ($first !== null && ((int) $code < $first || (int) $code > $last))) {
                    continue;
                }
                $done[$code] = true;
                [$a, $b, $c] = [-($now[$code] ?? 0), -($before[$code] ?? 0), -($year[$code] ?? 0)];
                $sum = [$sum[0] + $a, $sum[1] + $b, $sum[2] + $c];
                $table->row([$ledger->accounts()[$code]->name, ...$year ? [$c] : [], $a, Cell::muted($b), Cell::muted(self::change($a, $b))]);
            }
            $table->row([$title, ...$year ? [$sum[2]] : [], $sum[0], $sum[1], self::change($sum[0], $sum[1])], kind: $first === null ? 'total' : 'sub');
        }

        return [$table];
    }
}
