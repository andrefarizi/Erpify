<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;
use Illuminate\Support\Facades\DB;

/** Nilai stok hari ini per kategori dan gudang. */
final class StockValue extends Report
{
    public const CONTROLS = ['cabang'];

    public function subtitle(): string
    {
        return 'Stok saat ini di semua gudang, menurut harga pokok rata-rata';
    }

    public function blocks(): array
    {
        $warehouses = DB::table('warehouses')->whereIn('branch_id', $this->scope->branches)->orderBy('id')->pluck('name', 'id');
        $rows = DB::table('stock_balances as s')->join('products as p', 'p.id', 's.product_id')->whereIn('s.warehouse_id', $warehouses->keys())->where('s.qty', '>', 0)->groupByRaw('1, 2')
            ->selectRaw("coalesce(p.data->>'kategori', 'Tanpa kategori') as name, s.warehouse_id, count(*) as n, sum(s.value) as value")->get()->groupBy('name')->sortByDesc(fn ($g) => $g->sum('value'));
        $table = new Table(['Kategori' => 0, 'Produk>' => 100] + $warehouses->mapWithKeys(fn ($n) => ["$n>" => 170])->all() + ['Total>' => 170], 45);
        $counts = DB::table('stock_balances as s')->join('products as p', 'p.id', 's.product_id')->whereIn('s.warehouse_id', $warehouses->keys())->where('s.qty', '>', 0)->groupByRaw('1')->selectRaw("coalesce(p.data->>'kategori', 'Tanpa kategori') as name, count(distinct p.id) as n")->pluck('n', 'name');
        foreach ($rows as $name => $group) {
            $table->row([Cell::bold($name), angka($counts[$name]), ...$warehouses->keys()->map(fn ($id) => (float) $group->where('warehouse_id', $id)->sum('value'))->all(), Cell::bold((float) $group->sum('value'))]);
        }
        $all = $rows->flatten(1);

        return [$table->total(['Total', angka($counts->sum()), ...$warehouses->keys()->map(fn ($id) => (float) $all->where('warehouse_id', $id)->sum('value'))->all(), (float) $all->sum('value')])];
    }
}
