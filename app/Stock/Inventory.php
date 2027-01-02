<?php

namespace App\Stock;

use App\Support\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Stok satu cabang: jumlah per gudang, yang sudah dipesan pelanggan, dan yang masih bisa dijual. Semua dalam satuan dasar. */
final class Inventory
{
    private readonly int $branch;

    public function __construct()
    {
        $this->branch = (int) session('branch_id');
    }

    /** @return Collection<int, string> id => nama gudang aktif. Karantina tidak ikut karena isinya tidak dijual. */
    public function warehouses(): Collection
    {
        return DB::table('warehouses')->where(['branch_id' => $this->branch, 'is_active' => true])->where('name', 'not like', 'Karantina%')->orderBy('id')->pluck('name', 'id');
    }

    /** Satu baris per produk: qty, value, reserved (dipesan pelanggan), dan available (bisa dijual). */
    public function products(): Builder
    {
        $sellable = $this->warehouses()->keys()->implode(',') ?: '0';
        $stock = DB::table('stock_balances as s')->join('warehouses as w', 'w.id', 's.warehouse_id')->where('w.branch_id', $this->branch)->groupBy('s.product_id')
            ->selectRaw("s.product_id, sum(s.value) as value, sum(s.qty) filter (where s.warehouse_id in ($sellable)) as qty");
        $rows = DB::table('products as p')->leftJoinSub($stock, 's', 's.product_id', 'p.id')->leftJoinSub($this->reserved(), 'r', 'r.sku', 'p.sku')
            ->selectRaw("p.id, p.sku, p.name, p.data, p.min_stock, p.is_active, lower(coalesce(p.data->>'satuan_dasar', 'pcs')) as unit, coalesce(s.qty, 0) as qty, coalesce(s.value, 0) as value, coalesce(r.qty, 0) as reserved, coalesce(s.qty, 0) - coalesce(r.qty, 0) as available");

        return DB::query()->fromSub($rows, 'x');
    }

    /** Pesanan penjualan yang sudah disetujui, dikurangi yang sudah dikirim dengan surat jalan. */
    private function reserved(): Builder
    {

        $lines = fn (string $type, string $order, array $status, string $qty) => DB::table('records as d')->join('record_lines as l', 'l.doc_id', 'd.id')->join('products as p', 'p.sku', DB::raw("split_part(l.data->>'sku', ',', 1)"))
            ->leftJoin('units as n', 'n.name', DB::raw("l.data->>'satuan'"))->leftJoin('product_units as u', fn ($j) => $j->on('u.product_id', 'p.id')->on('u.unit_id', 'n.id'))
            ->where(['d.type' => $type, 'd.branch_id' => $this->branch])->whereIn('d.status', $status)->groupByRaw('1, 2')->selectRaw("$order as number, p.sku, sum($qty * coalesce(u.factor, 1)) as qty");
        $ordered = $lines('pesanan-penjualan', 'd.number', ['approved'], "(l.data->>'jumlah')::numeric");
        $sent = $lines('surat-jalan', "d.data->>'pesanan'", ['approved', 'posted'], "(l.data->>'dikirim')::numeric");

        return DB::query()->fromSub($ordered, 'o')->leftJoinSub($sent, 't', fn ($j) => $j->on('t.number', 'o.number')->on('t.sku', 'o.sku'))->groupBy('o.sku')->selectRaw('o.sku, sum(greatest(0, o.qty - coalesce(t.qty, 0))) as qty');
    }

    /** Yang tinggal sedikit: aktif, punya batas minimum, dan yang bisa dijual kurang dari itu. */
    public static function low(Builder $products): Builder
    {
        return $products->where('x.is_active', true)->where('x.min_stock', '>', 0)->whereColumn('x.available', '<', 'x.min_stock');
    }

    /** Masih ada isinya tetapi tidak masuk atau keluar sama sekali selama sekian hari. */
    public static function idle(Builder $products, int $days = 90): Builder
    {
        return $products->where('x.qty', '>', 0)->whereNotExists(fn ($q) => $q->from('stock_movements as m')->whereColumn('m.product_id', 'x.id')->where('m.moved_on', '>', Period::today()->subDays($days)->toDateString()));
    }

    /** @return Collection<int, Collection<int, float>> produk => gudang => jumlah */
    public function perWarehouse(Collection $products): Collection
    {
        return DB::table('stock_balances')->whereIn('product_id', $products)->whereIn('warehouse_id', $this->warehouses()->keys())->get()->groupBy('product_id')->map->pluck('qty', 'warehouse_id');
    }

    /** @return Collection<int, float> produk => jumlah yang dikirim atau dijual sejak sekian hari lalu */
    public function sold(Collection $products, int $days = 30): Collection
    {
        return DB::table('stock_movements as m')->join('warehouses as w', 'w.id', 'm.warehouse_id')->join('records as r', 'r.id', 'm.source_id')->where('m.source_type', 'records')->whereIn('r.type', ['surat-jalan', 'transaksi'])
            ->where('w.branch_id', $this->branch)->whereIn('m.product_id', $products)->where('m.moved_on', '>', Period::today()->subDays($days)->toDateString())->groupBy('m.product_id')->selectRaw('m.product_id, -sum(m.qty) as qty')->pluck('qty', 'product_id')->map(floatval(...));
    }

    /** Batch yang masih ada isinya, paling dekat kedaluwarsa di atas. */
    public function batches(): Builder
    {
        $cost = DB::table('stock_balances')->where('qty', '>', 0)->selectRaw('warehouse_id, product_id, value / qty as cost');

        return DB::table('batch_stock as b')->join('warehouses as w', 'w.id', 'b.warehouse_id')->join('products as p', 'p.id', 'b.product_id')->leftJoinSub($cost, 'c', fn ($j) => $j->on('c.warehouse_id', 'b.warehouse_id')->on('c.product_id', 'b.product_id'))
            ->where('w.branch_id', $this->branch)->where('b.rest', '>', 0)->orderBy('b.expires_on')->orderBy('b.id')->selectRaw('b.id, b.code, b.expires_on, b.rest, p.id as product_id, p.sku, p.name, w.name as warehouse, b.rest * coalesce(c.cost, 0) as value, b.expires_on - ?::date as days', [Period::today()->toDateString()]);
    }
}
