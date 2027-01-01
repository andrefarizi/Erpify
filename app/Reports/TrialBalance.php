<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;

final class TrialBalance extends Report
{
    public function subtitle(): string
    {
        return 'Semua akun per '.$this->scope->until->translatedFormat('j F Y');
    }

    public function blocks(): array
    {
        $ledger = $this->ledger();
        $now = $ledger->rollUp($ledger->balances($this->scope->until->toDateString()));
        $before = $this->scope->compare ? $ledger->rollUp($ledger->balances($this->scope->previous()[1]->toDateString())) : null;
        $table = new Table(['Kode' => 100, 'Akun' => 0] + ($before ? [$this->scope->label($this->scope->previous()[0]).'>' => 180] : []) + ['Debit>' => 180, 'Kredit>' => 180], 45);
        $sum = [0.0, 0.0];
        foreach ($now->keys()->merge($before?->keys())->unique()->sort() as $code) {
            $amount = round($now[$code] ?? 0, 2);
            if ($amount == 0 && round($before[$code] ?? 0, 2) == 0) {
                continue;
            }
            $sum = [$sum[0] + max(0, $amount), $sum[1] + max(0, -$amount)];
            $table->row([(string) $code, Cell::link($ledger->accounts()[$code]->name, route('reports.show', ['buku-besar', 'akun' => $code] + array_intersect_key($this->request->query(), ['bulan' => 1, 'cabang' => 1]))), ...$before ? [Cell::muted($before[$code] ?? 0.0)] : [], $amount > 0 ? $amount : null, $amount < 0 ? -$amount : null]);
        }

        return [$table->total([null, 'Total', ...$before ? [null] : [], ...$sum])];
    }
}
