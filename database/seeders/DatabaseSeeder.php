<?php

namespace Database\Seeders;

use App\Http\Middleware\SetTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Data contoh untuk dicoba di komputer sendiri. Semua akun memakai kata sandi: rahasia123 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh diisi di server produksi.');
        }

        DB::transaction(function () {
            $company = DB::table('companies')->insertGetId(['code' => 'TRG', 'name' => 'PT Toba Rasa Grosir']);
            $people = ['hendra' => 'Hendra Lim', 'rina' => 'Rina Siregar', 'sari' => 'Sari Nasution', 'yusuf' => 'Yusuf Lubis'];
            foreach ($people as $key => $name) {
                $user[$key] = DB::table('users')->insertGetId(['name' => $name, 'email' => "$key@tobarasa.test", 'password' => Hash::make('rahasia123')]);
            }
            SetTenant::use($company, $user['hendra']);

            $branch = DB::table('branches')->insertGetId(['code' => 'MDN', 'name' => 'Medan']);
            DB::table('branches')->insert(['code' => 'PMS', 'name' => 'Pematangsiantar']);

            $docs = fn (array $tables, array $actions) => array_merge(...array_map(fn ($t) => array_map(fn ($a) => "$t.$a", $actions), $tables));
            $buy = ['purchase_requisitions', 'purchase_orders'];
            $move = ['goods_receipts', 'stock_transfers', 'stock_adjustments'];
            $look = ['master_data.view', 'stock.view'];
            $roles = [
                'hendra' => ['Direktur', DB::table('permissions')->pluck('code')->all(), null],
                'rina' => ['Manajer pembelian', [...$look, ...$docs($buy, ['view', 'create', 'approve', 'void']), ...$docs($move, ['view']), 'master_data.manage', 'journals.view'], null],
                'sari' => ['Admin pembelian', [...$look, ...$docs($buy, ['view', 'create']), 'goods_receipts.view'], $branch],
                'yusuf' => ['Staf gudang', [...$look, ...$docs(['purchase_requisitions'], ['view', 'create']), 'purchase_orders.view', ...$docs($move, ['view', 'create', 'approve', 'void'])], $branch],
            ];
            foreach ($roles as $key => [$name, $codes, $in]) {
                $role = DB::table('roles')->insertGetId(['name' => $name]);
                DB::table('role_permissions')->insert(array_map(fn ($c) => ['role_id' => $role, 'permission_code' => $c], $codes));
                DB::table('user_roles')->insert(['user_id' => $user[$key], 'role_id' => $role, 'branch_id' => $in]);
            }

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
            foreach ([['KOP-250', 'Kopi Sidikalang 250 g', 'PCS', 60, 'DUS48', 48, 128, 22500], ['KOP-1000', 'Kopi Sidikalang 1 kg', 'PCS', 40, 'DUS12', 12, 31, 95800], ['GUL-500', 'Gula aren 500 g', 'PCS', 60, 'DUS12', 12, 14, 40000], ['BRS-005', 'Beras Tanjung 5 kg', 'SAK', 80, null, null, 120, 68000], ['MNY-001', 'Minyak goreng 1 L', 'BTL', 120, 'DUS12', 12, 22, 17000]] as [$sku, $name, $base, $min, $pack, $factor, $qty, $cost]) {
                $product = DB::table('products')->insertGetId(['sku' => $sku, 'name' => $name, 'min_stock' => $min]);
                DB::table('product_units')->insert(['product_id' => $product, 'unit_id' => $unit[$base], 'factor' => 1]);
                if ($pack) {
                    DB::table('product_units')->insert(['product_id' => $product, 'unit_id' => $unit[$pack], 'factor' => $factor]);
                }
                DB::table('stock_adjustment_lines')->insert(['doc_id' => $opening, 'product_id' => $product, 'qty' => $qty, 'value' => $qty * $cost]);
            }
            DB::table('stock_adjustments')->where('id', $opening)->update(['status' => 'posted']);
        });
    }
}
