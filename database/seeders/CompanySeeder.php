<?php

namespace Database\Seeders;

use App\Http\Middleware\SetTenant;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Perusahaan, cabang, pengguna, dan hak akses contoh. */
class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $company = DB::table('companies')->insertGetId(['code' => 'TRG', 'name' => 'PT Toba Rasa Grosir']);
        $people = ['hendra' => 'Hendra Lim', 'rina' => 'Rina Siregar', 'sari' => 'Sari Nasution', 'yusuf' => 'Yusuf Lubis', 'putri' => 'Putri Harahap'];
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
        $modules = array_keys(Modules::withRecords());
        $roles = [
            'hendra' => ['Direktur', DB::table('permissions')->pluck('code')->all(), null],
            'rina' => ['Manajer pembelian', [...$look, ...$docs($buy, ['view', 'create', 'approve', 'void']), ...$docs($move, ['view']), 'master_data.manage', 'journals.view', ...$docs($modules, ['view', 'create', 'approve', 'void'])], null],
            'sari' => ['Admin pembelian', [...$look, ...$docs($buy, ['view', 'create']), 'goods_receipts.view', ...$docs(['penjualan', 'keuangan', 'layanan', 'kontrak'], ['view', 'create'])], $branch],
            'yusuf' => ['Staf gudang', [...$look, ...$docs(['purchase_requisitions'], ['view', 'create']), 'purchase_orders.view', ...$docs($move, ['view', 'create', 'approve', 'void']), ...$docs(['produksi', 'kualitas', 'armada', 'pemeliharaan'], ['view', 'create'])], $branch],
            'putri' => ['Kasir', ['stock.view', ...$docs(['kasir'], ['view', 'create'])], $branch],
        ];
        foreach ($roles as $key => [$name, $codes, $in]) {
            $role = DB::table('roles')->insertGetId(['name' => $name]);
            DB::table('role_permissions')->insert(array_map(fn ($c) => ['role_id' => $role, 'permission_code' => $c], $codes));
            DB::table('user_roles')->insert(['user_id' => $user[$key], 'role_id' => $role, 'branch_id' => $in]);
        }
    }
}
