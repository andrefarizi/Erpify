<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class SalesByProduct extends Report
{
    private const TOP = 5;

    public function blocks(): array
    {
        $now = $this->products($this->scope->from->toDateString(), $this->scope->until->toDateString());
        $before = $this->scope->compare ? $this->products(...array_map(fn ($d) => $d->toDateString(), $this->scope->previous()))->keyBy('sku') : null;
        $top = $now->take(self::TOP);
        $rest = $now->skip(self::TOP);
        $margin = fn (Collection $rows) => $rows->sum('net') > 0 ? round(($rows->sum('net') - $rows->sum('cost')) / $rows->sum('net') * 100).'%' : '-';
        $table = new Table(['Produk' => 0, 'Terjual>' => 110, 'Penjualan>' => 130] + ($before ? [$this->scope->label($this->scope->previous()[0]).'>' => 130] : []) + ['Margin>' => 79], 45, 'Rincian');
        $row = fn (string|Cell $name, ?string $sold, Collection $rows, ?float $last) => [$name, $sold, $rows->sum('net'), ...$before ? [Cell::muted($last)] : [], $margin($rows)];
        foreach ($top as $p) {
            $table->row($row(Cell::bold($p->name), angka(round($p->qty)).' '.$p->base, collect([$p]), $before[$p->sku]->net ?? 0.0));
        }
        if ($rest->isNotEmpty()) {
            $table->row($row(Cell::bold('Produk lain'), null, $rest, $before?->except($top->pluck('sku'))->sum('net')));
        }

        return [['grid' => [
            [['ranks' => 'Lima teratas, juta rupiah', 'rows' => $top->mapWithKeys(fn ($p) => [$p->name => round($p->net / 1e6)])->all()]],
            [$table->total($row('Total', null, $now, $before?->sum('net')))],
        ], 'sizes' => '480px 1fr', 'gap' => 40, 'inside' => true]];
    }

    /** Harga pokok memakai rata-rata stok sekarang. shortcut: bukan harga pokok saat terjual, simpan biaya per baris bila margin historis dibutuhkan */
    private function products(string $from, string $until): Collection
    {
        $cost = DB::table('stock_balances')->groupBy('product_id')->selectRaw('product_id, sum(value) / nullif(sum(qty), 0) as cost');

        return DB::query()->fromSub(Sales::lines($this->scope, $from, $until), 's')->leftJoin('products as p', 'p.sku', 's.sku')->leftJoin('units as n', 'n.name', 's.unit')->leftJoin('product_units as u', fn ($j) => $j->on('u.product_id', 'p.id')->on('u.unit_id', 'n.id'))
            ->leftJoinSub($cost, 'c', 'c.product_id', 'p.id')->groupByRaw("s.sku, s.name, p.data->>'satuan_dasar'")->orderByRaw('sum(s.net) desc')
            ->selectRaw("s.sku, s.name, lower(coalesce(p.data->>'satuan_dasar', 'pcs')) as base, sum(s.qty * coalesce(u.factor, 1)) as qty, sum(s.net) as net, sum(s.qty * coalesce(u.factor, 1) * coalesce(c.cost, 0)) as cost")->get()->each(fn ($r) => $r->net = (float) $r->net);
    }
}
