<?php

namespace App\Reports;

use App\Support\Table;
use Illuminate\Support\Collection;

/** Neraca. Laba bulan yang belum ditutup tampil sebagai Laba berjalan. */
final class BalanceSheet extends Report
{
    public function subtitle(): string
    {
        return $this->company().', per '.$this->scope->until->translatedFormat('j F Y');
    }

    public function blocks(): array
    {
        $ledger = $this->ledger();
        $dates = [$this->scope->until, ...$this->scope->compare ? [$this->scope->previous()[1]] : []];
        $balances = array_map(fn ($d) => $ledger->rollUp($ledger->balances($d->toDateString())), $dates);
        $names = $ledger->accounts()->map(fn ($a) => $a->name);

        $table = function (string $title, callable $in, int $sign, string $total, array $extra = []) use ($balances, $names): array {
            $columns = ['' => 0, $this->scope->label().'>' => 180] + ($this->scope->compare ? [$this->scope->label($this->scope->previous()[0]).'>' => 160] : []);
            $sheet = new Table($columns, 45, $title);
            $sums = array_fill(0, count($balances), 0.0);
            $codes = collect($balances)->flatMap(fn (Collection $b) => $b->keys())->unique()->filter(fn ($c) => $in((int) $c))->sort();
            foreach ($codes as $code) {
                $values = array_map(fn ($b) => $sign * ($b[$code] ?? 0.0), $balances);
                $sums = array_map(fn ($a, $b) => $a + $b, $sums, $values);
                $sheet->row([$code == '1500' ? 'Harga perolehan' : $names[$code], ...$values]);
            }
            foreach ($extra as $label => $values) {
                $sums = array_map(fn ($a, $b) => $a + $b, $sums, $values);
                $sheet->row([$label, ...$values]);
            }

            return [$sheet->total([$total, ...$sums]), $sums[0]];
        };
        $profit = array_map(fn (Collection $b) => -$b->filter(fn ($v, $c) => (int) $c >= 4000)->sum(), $balances);
        [$current, $a] = $table('Aset lancar', fn ($c) => $c < 1500, 1, 'Jumlah aset lancar');
        [$fixed, $b] = $table('Aset tetap', fn ($c) => $c >= 1500 && $c < 2000, 1, 'Jumlah aset tetap');
        [$debt, $c] = $table('Kewajiban', fn ($c) => $c >= 2000 && $c < 3000, -1, 'Jumlah kewajiban');
        [$equity, $d] = $table('Ekuitas', fn ($c) => $c >= 3000 && $c < 4000, -1, 'Jumlah ekuitas', ['Laba berjalan' => $profit]);
        $balanced = round($a + $b - $c - $d) == 0;

        return [
            ['alert' => $balanced ? ['success', 'Neraca seimbang', 'Total aset sama dengan total kewajiban dan ekuitas, '.rupiah($a + $b).'.'] : ['danger', 'Neraca tidak seimbang', 'Selisihnya '.rupiah($a + $b - $c - $d).'. Jalankan Pemeriksaan data untuk mencari penyebabnya.']],
            ['grid' => [[$current, $fixed, ['sum' => 'Total aset', 'value' => $a + $b]], [$debt, $equity, ['sum' => 'Total kewajiban dan ekuitas', 'value' => $c + $d]]]],
        ];
    }
}
