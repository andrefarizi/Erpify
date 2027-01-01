<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Prospek penjualan, mutasi bank yang belum dicocokkan, dan batch barang yang dekat kedaluwarsa. */
class PipelineSeeder extends Seeder
{
    /** Nama, tahap, nilai dalam juta, kebutuhan, sales, umur dalam hari. */
    private const LEADS = [
        ['Kedai Tuak Ria', 'Baru', 18, 'Kopi curah, dari pameran', 'Andi Wijaya', 3], ['Toko Mekar', 'Baru', 12, 'Sembako bulanan', 'Putri Harahap', 2], ['Hotel Danau Asri', 'Baru', 16, 'Teh dan kopi kamar', 'Andi Wijaya', 1],
        ['Koperasi Harapan', 'Dihubungi', 34, 'Telepon lagi 29 Des', 'Putri Harahap', 8], ['RM Pagaruyung', 'Dihubungi', 18, 'Minta contoh barang', 'Andi Wijaya', 6],
        ['Minimarket Simpang Pos', 'Penawaran dikirim', 18.516221, 'QT/MDN/2026/12/00067', 'Lestari Ginting', 10], ['Grosir Padang Bulan', 'Penawaran dikirim', 42.5, 'QT/MDN/2026/12/00064', 'Lestari Ginting', 14],
        ['Toko Amanah', 'Negosiasi', 27, 'Minta tempo 45 hari', 'Andi Wijaya', 12],
        ['Toko Berkah Jaya', 'Menang', 10.86135, 'SO/MDN/2026/12/00091', 'Lestari Ginting', 9], ['Kedai Kopi Lintong', 'Menang', 23, 'SO/MDN/2026/12/00086', 'Andi Wijaya', 20], ['Toko Sinar Pagi', 'Menang', 21.6, 'SO/MDN/2026/12/00080', 'Putri Harahap', 24], ['Warung Bu Tini', 'Menang', 32.5, 'SO/MDN/2026/12/00074', 'Lestari Ginting', 19],
    ];

    private const CHANCE = ['Baru' => 10, 'Dihubungi' => 25, 'Penawaran dikirim' => 40, 'Negosiasi' => 70, 'Menang' => 100];

    public function run(): void
    {
        $this->leads();
        $this->mutations();
        $this->batches();
    }

    private function leads(): void
    {
        $today = Sample::today();
        $branch = DB::table('branches')->where('code', 'MDN')->value('id');
        foreach (self::LEADS as $i => [$name, $stage, $value, $need, $sales, $age]) {
            $won = $stage === 'Menang';
            $quote = str_starts_with($need, 'QT/') || $won;
            $need = preg_replace('#/\d{4}/\d\d/#', $today->format('/Y/m/'), $need);
            $at = fn (int $days, string $time) => $today->copy()->subDays($days)->format("Y-m-d\T").$time;
            $id = DB::table('records')->insertGetId(['branch_id' => $branch, 'type' => 'prospek', 'prefix' => 'PSK', 'doc_date' => $today->copy()->subDays($won ? $age % 9 : $age)->toDateString(), 'party' => $name, 'amount' => $value * 1e6, 'stage' => $stage, 'data' => json_encode(array_filter([
                'kontak' => $name === 'Toko Amanah' ? 'Haji Rahmat' : ['Ibu Ratna', 'Pak Hasan', 'Ibu Lina', 'Pak Darma'][$i % 4], 'telepon' => $name === 'Toko Amanah' ? '0812 6000 1188' : sprintf('0813 7000 %04d', 2211 + $i * 131),
                'alamat' => $name === 'Toko Amanah' ? 'Jl. Krakatau 77, Medan' : 'Medan', 'sumber' => str_contains($need, 'pameran') ? 'Pameran' : 'Kunjungan sales', 'sales' => $sales, 'kebutuhan' => $quote ? null : $need, $won ? 'pesanan' : 'penawaran' => $quote ? $need : null,
                'kemungkinan' => self::CHANCE[$stage], 'kemungkinan_lalu' => ['Negosiasi' => 40][$stage] ?? null, 'dibuat' => $today->copy()->subDays($age)->toDateString(), 'tindak_lanjut' => $won ? null : $today->copy()->addDays($name === 'Toko Amanah' ? 2 : 1 + $i % 4)->format('Y-m-d\T10:00'), 'cara' => $won ? null : 'Telepon',
            ]), JSON_UNESCAPED_UNICODE)]);
            $log = $name === 'Toko Amanah' ? [['kunjungan', 'Kunjungan pertama ke toko', $at(6, '10:30')], ['email', 'Mengirim katalog kopi dan gula', $at(2, '14:05')], ['telepon', 'Telepon, minta harga untuk 40 dus', $at(0, '09:20')]] : [['kunjungan', $age > 5 ? 'Kunjungan pertama' : 'Prospek dicatat', $at($age, '10:15')]];
            DB::table('record_lines')->insert(array_map(fn ($l) => ['doc_id' => $id, 'data' => json_encode(['jenis' => $l[0], 'kegiatan' => $l[1], 'waktu' => $l[2], 'oleh' => $sales], JSON_UNESCAPED_UNICODE)], $log));
            if ($won) {
                DB::table('records')->where('id', $id)->update(['status' => 'posted']);
            }
        }
    }

    private function mutations(): void
    {
        $today = Sample::today();
        $bank = DB::table('entries')->where(['type' => 'rekening', 'name' => 'Mandiri Penjualan'])->value('id');
        $receipts = DB::table('records')->where(['type' => 'uang-masuk', 'status' => 'posted'])->where('data->rekening', 'Mandiri Penjualan')->where('doc_date', '>=', $today->copy()->subDays(8)->toDateString())->orderBy('doc_date')->get(['id', 'doc_date', 'party', 'amount']);
        $rows = $receipts->map(fn ($r) => ['bank_id' => $bank, 'tx_date' => $r->doc_date, 'description' => 'TRSF '.mb_strtoupper($r->party), 'amount' => $r->amount, 'record_id' => $r->id, 'auto' => true])->all();
        foreach ([[2, 'BIAYA ADM', -15000], [2, 'BUNGA', 65000], [4, 'SETORAN TUNAI', 2800000]] as [$back, $text, $amount]) {
            $rows[] = ['bank_id' => $bank, 'tx_date' => $today->copy()->subDays($back)->toDateString(), 'description' => $text, 'amount' => $amount, 'record_id' => null, 'auto' => false];
        }
        DB::table('bank_mutations')->insert($rows);
        foreach (['BCA Operasional' => 0, 'Mandiri Penjualan' => 1, 'BRI Gaji' => 3, 'Kas kecil' => 0] as $name => $back) {
            DB::update("update entries set data = data || jsonb_build_object('terakhir_dicocokkan', ?::text) where type = 'rekening' and name = ?", [$today->copy()->subDays($back)->toDateString(), $name]);
        }
    }

    private function batches(): void
    {
        $today = Sample::today();
        DB::table('batches')->delete(); // yang dibuat penerimaan contoh diganti dengan susunan di desain
        $main = DB::table('warehouses')->where('name', 'Gudang utama')->value('id');
        $products = DB::table('products')->pluck('id', 'sku');
        $add = fn (string $sku, string $code, int $days, float $qty) => DB::table('batches')->insert(['warehouse_id' => $main, 'product_id' => $products[$sku], 'code' => $code, 'expires_on' => $today->copy()->addDays($days)->toDateString(), 'qty' => $qty]);
        foreach ([['CKL-200', 'CKL-2607', 15, 24], ['TEH-100', 'TEH-2601', 23, 36], ['GUL-500', 'GUL-2608', 36, 14], ['MNY-001', 'MNY-2602', 48, 22], ['BRS-005', 'BRS-2609', 54, 40], ['GRM-500', 'GRM-2512', 59, 60]] as $b) {
            $add(...$b);
        }
        $others = DB::table('stock_balances as s')->join('products as p', 'p.id', 's.product_id')->where('s.warehouse_id', $main)->where('s.qty', '>', 20)->whereNotIn('p.sku', ['CKL-200', 'TEH-100', 'GUL-500', 'MNY-001', 'BRS-005', 'GRM-500'])->whereNotIn('p.data->kategori', ['Kemasan'])->orderBy('p.id')->limit(140)->get(['p.sku', 's.qty']);
        foreach ($others as $i => $o) {
            $days = $i < 2 ? -6 - $i * 9 : ($i < 27 ? 64 + $i * 4 : 190 + $i * 3 % 250);
            $add($o->sku, strtok($o->sku, '-').'-'.$today->copy()->addDays($days)->subYear()->format('ym'), $days, $i < 2 ? 4 + $i * 3 : max(1, floor($o->qty * 0.6)));
        }
    }
}
