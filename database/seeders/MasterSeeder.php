<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Akun, satuan, gudang, mitra, produk, dan saldo awal stok contoh. */
class MasterSeeder extends Seeder
{
    /** Akun selain yang ada di data contoh: kode => [nama, jenis, induk]. Laporan menjumlahkan akun anak ke induknya. */
    private const ACCOUNTS = [
        '1110' => ['BCA Operasional', 'asset', '1100'], '1111' => ['BCA Lama', 'asset', '1100'], '1120' => ['Mandiri Penjualan', 'asset', '1100'], '1130' => ['BRI Gaji', 'asset', '1100'], '1190' => ['Kas kecil', 'asset', '1100'],
        '1350' => ['Barang dalam proses', 'asset', null], '1400' => ['Uang muka', 'asset', null], '1410' => ['PPN masukan', 'asset', '1400'], '1500' => ['Aset tetap', 'asset', null], '1590' => ['Akumulasi penyusutan', 'asset', null],
        '2200' => ['Hutang pajak', 'liability', null], '2210' => ['Hutang PPN', 'liability', '2200'], '2220' => ['Hutang PPh 21', 'liability', '2200'], '2230' => ['Hutang PPh 23', 'liability', '2200'], '2240' => ['Hutang PPh badan', 'liability', '2200'], '2250' => ['Hutang BPJS', 'liability', '2200'],
        '2300' => ['Hutang bank', 'liability', null], '3200' => ['Laba ditahan', 'equity', null], '4190' => ['Retur dan potongan', 'revenue', null], '4900' => ['Pendapatan bunga', 'revenue', null],
        '5200' => ['Beban gaji', 'expense', null], '5300' => ['Beban operasional lain', 'expense', null], '5310' => ['Beban sewa', 'expense', '5300'], '5320' => ['Beban angkut', 'expense', '5300'], '5330' => ['Listrik, air, dan internet', 'expense', '5300'],
        '5340' => ['Penyusutan', 'expense', '5300'], '5350' => ['Beban lain', 'expense', '5300'], '5351' => ['Selisih stok', 'expense', '5350'], '5352' => ['Selisih nilai persediaan', 'expense', '5350'], '5800' => ['Beban bunga', 'expense', null], '5900' => ['Pajak penghasilan', 'expense', null],
    ];

    private const TYPES = ['Aset' => 'asset', 'Kewajiban' => 'liability', 'Ekuitas' => 'equity', 'Pendapatan' => 'revenue', 'Beban' => 'expense'];

    /** Barang tambahan yang disebut di dokumen contoh: kode => [nama, kategori, satuan, harga pokok, harga jual, stok, minimum] */
    private const PRODUCTS = [
        'TEH-020' => ['Teh rempah 20 kantong', 'Kopi dan teh', 'Pcs', 9500, 13500, 140, 60], 'BMB-050' => ['Bumbu andaliman 50 g', 'Bumbu', 'Pcs', 6200, 9500, 210, 80], 'KMS-250' => ['Kemasan 250 g', 'Kemasan', 'Pcs', 650, 900, 480, 500],
        'LBL-250' => ['Label 250 g', 'Kemasan', 'Pcs', 120, 200, 2400, 1000], 'BJI-001' => ['Biji kopi Sidikalang', 'Kopi dan teh', 'Kg', 74000, 92000, 210, 200], 'SCD-011' => ['Elemen pemanas mesin segel', 'Kemasan', 'Pcs', 185000, 230000, 1, 1],
    ];

    /** Stok yang disimpan di Gudang Belawan. Yang tidak disebut dibagi 80 banding 20. */
    private const BELAWAN = ['KOP-250' => 31, 'GUL-500' => 0, 'BRS-005' => 40, 'KOP-1000' => 12, 'MNY-001' => 18, 'TEH-100' => 0, 'GRM-500' => 60, 'CKL-200' => 24, 'KMS-250' => 0, 'BJI-001' => 0];

    private const MINIMUM = ['GUL-500' => 60, 'BRS-005' => 80, 'KOP-1000' => 40, 'MNY-001' => 120, 'TEH-100' => 30, 'GRM-500' => 100, 'CKL-200' => 40];

    public function run(): void
    {
        $sample = Sample::read('data-induk')['masters'];
        $branch = DB::table('branches')->where('code', 'MDN')->value('id');

        foreach ($sample['akun'] as $row) {
            [$code, $name] = explode(' ', $row['name'], 2);
            $account[$code] = DB::table('accounts')->insertGetId(['code' => $code, 'name' => $name, 'type' => self::TYPES[$row['data']['ket']], 'data' => json_encode(['type' => null] + $row['data'], JSON_UNESCAPED_UNICODE)]);
        }
        foreach (self::ACCOUNTS as $code => [$name, $type, $parent]) {
            $account[$code] = DB::table('accounts')->insertGetId(['code' => $code, 'name' => $name, 'type' => $type, 'data' => json_encode(['ket' => array_search($type, self::TYPES), 'saldo_normal' => in_array($type, ['asset', 'expense'], true) ? 'Debit' : 'Kredit', 'jurnal_manual' => 'Diizinkan'] + ($parent ? ['induk' => $parent] : []))]);
        }
        DB::table('posting_accounts')->insert([['purpose' => 'inventory', 'account_id' => $account[1300]], ['purpose' => 'grni', 'account_id' => $account[2110]], ['purpose' => 'inventory_variance', 'account_id' => $account[5352]]]);

        foreach (['PCS' => 'Pcs', 'SAK' => 'Sak', 'BTL' => 'Botol', 'KG' => 'Kg', 'DUS' => 'Dus', 'RCG' => 'Renceng', 'BALL' => 'Bal'] as $code => $name) {
            $unit[$name] = DB::table('units')->insertGetId(['code' => $code, 'name' => $name]);
        }
        foreach ($sample['gudang'] as $i => $row) {
            $warehouse[$row['name']] = DB::table('warehouses')->insertGetId(['branch_id' => $branch, 'code' => ['G1', 'G2', 'KRT'][$i], 'name' => $row['name'], 'data' => json_encode($row['data'] + ['cabang' => 'Medan', 'alamat' => $row['data']['ket']], JSON_UNESCAPED_UNICODE)]);
        }
        foreach (['pemasok' => ['V', 'is_vendor'], 'pelanggan' => ['C', 'is_customer']] as $type => [$prefix, $flag]) {
            foreach ($sample[$type] as $i => $row) {
                $kind = explode(',', $row['data']['ket'])[0];
                DB::table('partners')->insert(['code' => sprintf('%s-%04d', $prefix, $i + 1), 'name' => $row['name'], 'npwp' => $row['data']['npwp'] ?? null, $flag => true, 'is_active' => ($row['stage'] ?? '') !== 'Nonaktif', 'data' => json_encode($row['data'] + [$type === 'pemasok' ? 'kategori' : 'jenis' => $kind], JSON_UNESCAPED_UNICODE)]);
            }
        }
        $sales = ['Lestari Ginting', 'Andi Wijaya', 'Agus Salim', 'Citra Manik'];
        $rows = [];
        foreach ([['Pelanggan umum', 'Toko, Medan'], ['Toko Sinar Pagi', 'Toko, Medan'], ...Names::customers(177)] as $i => [$name, $note]) {
            $rows[] = ['code' => sprintf('C-%04d', 9 + $i), 'name' => $name, 'is_customer' => true, 'is_vendor' => false, 'is_active' => true, 'data' => json_encode(['ket' => $note, 'jenis' => strtok($note, ','), 'sales' => $sales[$i % 4], 'batas_kredit' => (5 + $i % 9 * 5) * 1000000, 'terpakai' => '0%', 'tempo' => 30, 'sejak' => Sample::today()->subDays(intdiv($i * $i, 20) + $i)->toDateString()] + ($i % 2 ? ['poin' => 180 + $i * 37 % 640] : []) + [ 'daftar_harga' => $i % 3 ? 'Grosir' : 'Eceran'] + ($i % 37 === 5 ? [] : ['npwp' => sprintf('01.%03d.%03d.%d-122.000', $i + 101, $i * 7 % 900 + 99, $i % 10)]))];
        }
        foreach (Names::vendors(38) as $i => [$name, $note]) {
            $rows[] = ['code' => sprintf('V-%04d', 9 + $i), 'name' => $name, 'is_customer' => false, 'is_vendor' => true, 'is_active' => $i % 10 !== 9 && $i !== 35, 'data' => json_encode(['ket' => $note, 'kategori' => strtok($note, ','), 'tempo' => [14, 21, 30][$i % 3], 'tepat_waktu' => (88 + $i % 12).'%', 'kontak' => ['Pak', 'Ibu'][$i % 2].' '.['Hasan', 'Purba', 'Lina', 'Darma', 'Sri'][$i % 5]])];
        }
        DB::table('partners')->insert($rows);
        foreach (['Minuman' => 22, 'Makanan ringan' => 25, 'Bahan kue' => 15] as $name => $margin) {
            DB::table('entries')->insert(['type' => 'kategori', 'code' => 'KTG-1'.$margin, 'name' => $name, 'data' => json_encode(['margin_bawaan' => $margin, 'akun_penjualan' => '4100 Penjualan', 'lacak_kedaluwarsa' => 'Ya'])]);
        }

        $products = array_map(fn ($r) => [$r['code'], $r['name'], $r['data']['kategori'], $r['data']['satuan_dasar'], $r['data']['harga_pokok'], $r['data']['price'], (float) $r['data']['stok'], $r['data']['min_stock'] ?? self::MINIMUM[$r['code']] ?? 60, array_diff_key($r['data'], array_flip(['price', 'stok', 'harga_pokok', 'min_stock'])), ($r['stage'] ?? '') !== 'Nonaktif'], $sample['produk']);
        foreach (self::PRODUCTS as $sku => [$name, $category, $base, $cost, $price, $qty, $min]) {
            $products[] = [$sku, $name, $category, $base, $cost, $price, $qty, $min, ['kategori' => $category], true];
        }
        $opening = [];
        foreach ($products as [$sku, $name, $category, $base, $cost, $price, $qty, $min, $data, $active]) {
            $product = DB::table('products')->insertGetId(['sku' => $sku, 'name' => $name, 'min_stock' => $min, 'price' => $price, 'is_active' => $active, 'data' => json_encode($data + ['pajak' => 'PPN 11%', 'harga_jual_eceran' => $price, 'harga_jual_grosir' => $sku === 'KOP-250' ? 27500 : round($price * 0.93, -2), 'rak_utama' => 'A-0'.(count($opening) % 9 + 1)], JSON_UNESCAPED_UNICODE)]);
            DB::table('product_units')->insert(['product_id' => $product, 'unit_id' => $unit[$base], 'factor' => 1]);
            if ($base !== 'Kg') {
                DB::table('product_units')->insert(['product_id' => $product, 'unit_id' => $unit['Dus'], 'factor' => str_ends_with($sku, '-250') ? 48 : 12]);
            }
            $opening[] = ['product_id' => $product, 'qty' => $qty, 'value' => $qty * $cost, 'belawan' => self::BELAWAN[$sku] ?? floor($qty * 0.2)];
        }
        foreach (array_chunk(Names::products(), 100) as $chunk) {
            foreach ($chunk as $i => [$sku, $name, $category, $base, $cost]) {
                $margin = Names::MARGIN[$category] ?? 20;
                $id = DB::table('products')->insertGetId(['sku' => $sku, 'name' => $name, 'min_stock' => 40, 'price' => round($cost * (1 + $margin / 100), -2), 'data' => json_encode(['kategori' => $category, 'pajak' => 'PPN 11%', 'rak_utama' => ['A', 'B', 'C'][$i % 3].'-'.sprintf('%02d', $i % 14 + 1)] + ($i % 45 === 7 ? [] : ['barcode' => '8991 '.sprintf('%04d %04d', crc32($sku) % 10000, crc32($name) % 10000).' '.$i % 10]))]);
                DB::table('product_units')->insert([['product_id' => $id, 'unit_id' => $unit[$base], 'factor' => 1], ['product_id' => $id, 'unit_id' => $unit['Dus'], 'factor' => $cost > 50000 ? 6 : 24]]);
            }
        }
        foreach (['Gudang utama', 'Gudang Belawan'] as $place) {
            $doc = DB::table('stock_adjustments')->insertGetId(['branch_id' => $branch, 'doc_date' => Sample::today()->startOfMonth()->subMonths(11), 'warehouse_id' => $warehouse[$place], 'account_id' => $account[3200], 'reason' => 'Saldo awal']);
            foreach ($opening as $l) {
                $qty = $place === 'Gudang utama' ? $l['qty'] - $l['belawan'] : $l['belawan'];
                if ($qty > 0) {
                    DB::table('stock_adjustment_lines')->insert(['doc_id' => $doc, 'product_id' => $l['product_id'], 'qty' => $qty, 'value' => round($l['value'] * $qty / $l['qty'])]);
                }
            }
            DB::table('stock_adjustments')->where('id', $doc)->update(['status' => 'posted']);
        }
    }
}
