<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Akun, satuan, gudang, mitra, produk, dan saldo awal stok contoh. */
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $branch = DB::table('branches')->where('code', 'MDN')->value('id');

        foreach (['1300' => ['Persediaan', 'asset'], '2110' => ['Barang diterima, belum ditagih', 'liability'], '3100' => ['Ekuitas saldo awal', 'equity'], '5910' => ['Selisih nilai persediaan', 'expense'], '5920' => ['Beban selisih stok', 'expense']] as $code => [$name, $kind]) {
            $account[$code] = DB::table('accounts')->insertGetId(['code' => $code, 'name' => $name, 'type' => $kind]);
        }
        DB::table('posting_accounts')->insert([['purpose' => 'inventory', 'account_id' => $account[1300]], ['purpose' => 'grni', 'account_id' => $account[2110]], ['purpose' => 'inventory_variance', 'account_id' => $account[5910]]]);

        foreach (['PCS' => 'Pcs', 'SAK' => 'Sak', 'BTL' => 'Botol', 'DUS12' => 'Dus isi 12', 'DUS48' => 'Dus isi 48'] as $code => $name) {
            $unit[$code] = DB::table('units')->insertGetId(['code' => $code, 'name' => $name]);
        }
        $warehouse = DB::table('warehouses')->insertGetId(['branch_id' => $branch, 'code' => 'G1', 'name' => 'Gudang utama']);
        DB::table('warehouses')->insert(['branch_id' => $branch, 'code' => 'G2', 'name' => 'Gudang Belawan']);
        foreach (['CV Kopi Sidikalang', 'PT Gula Deli Makmur', 'UD Beras Tanjung', 'PT Minyak Sawit Asri'] as $i => $name) {
            DB::table('partners')->insert(['code' => sprintf('V-%04d', $i + 1), 'name' => $name, 'is_vendor' => true]);
        }
        foreach (['Toko Berkah Jaya', 'Minimarket Simpang Pos'] as $i => $name) {
            DB::table('partners')->insert(['code' => sprintf('C-%04d', $i + 1), 'name' => $name, 'is_customer' => true]);
        }

        $opening = DB::table('stock_adjustments')->insertGetId(['branch_id' => $branch, 'doc_date' => today()->subDays(45), 'warehouse_id' => $warehouse, 'account_id' => $account[3100], 'reason' => 'Saldo awal']);
        foreach ([['KOP-250', 'Kopi Sidikalang 250 g', 'PCS', 60, 'DUS48', 48, 128, 22500, 32000], ['KOP-1000', 'Kopi Sidikalang 1 kg', 'PCS', 40, 'DUS12', 12, 31, 95800, 118000], ['GUL-500', 'Gula aren 500 g', 'PCS', 60, 'DUS12', 12, 14, 40000, 48000], ['BRS-005', 'Beras Tanjung 5 kg', 'SAK', 80, null, null, 120, 68000, 78000], ['MNY-001', 'Minyak goreng 1 L', 'BTL', 120, 'DUS12', 12, 22, 17000, 19500]] as [$sku, $name, $base, $min, $pack, $factor, $qty, $cost, $price]) {
            $product = DB::table('products')->insertGetId(['sku' => $sku, 'name' => $name, 'min_stock' => $min, 'price' => $price]);
            DB::table('product_units')->insert(['product_id' => $product, 'unit_id' => $unit[$base], 'factor' => 1]);
            if ($pack) {
                DB::table('product_units')->insert(['product_id' => $product, 'unit_id' => $unit[$pack], 'factor' => $factor]);
            }
            DB::table('stock_adjustment_lines')->insert(['doc_id' => $opening, 'product_id' => $product, 'qty' => $qty, 'value' => $qty * $cost]);
        }
        DB::table('stock_adjustments')->where('id', $opening)->update(['status' => 'posted']);
    }
}
