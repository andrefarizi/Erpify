<?php

namespace App\Reports;

use App\Finance\Ledger;
use App\Support\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Satu laporan. Kelas turunannya cukup menulis isi blocks(), lalu tampilan, unduhan Excel, dan cetaknya ikut jadi.
 *
 * Blok: Table, atau ['grid' => list kolom berisi blok], ['alert' => [tone, judul, isi]], ['ranks' => judul, 'rows' => [nama => nilai]],
 * ['sum' => tulisan, 'value' => angka], dan ['summary' => [[tulisan, angka], ...]] untuk ringkasan di kanan bawah.
 */
abstract class Report
{
    /** kelompok => [alamat => [kelas, judul, keterangan, hak akses]] */
    public const ALL = [
        'Keuangan' => [
            'neraca' => [BalanceSheet::class, 'Neraca', 'Aset, kewajiban, dan ekuitas pada satu tanggal', 'journals.view'], 'laba-rugi' => [ProfitLoss::class, 'Laba rugi', 'Pendapatan dan beban dalam satu periode', 'journals.view'],
            'arus-kas' => [CashFlow::class, 'Arus kas', 'Uang masuk dan keluar per kegiatan', 'journals.view'], 'neraca-saldo' => [TrialBalance::class, 'Neraca saldo', 'Saldo semua akun', 'journals.view'], 'buku-besar' => [GeneralLedger::class, 'Buku besar', 'Rincian transaksi per akun', 'journals.view'],
        ],
        'Penjualan dan pembelian' => [
            'penjualan-pelanggan' => [SalesByCustomer::class, 'Penjualan per pelanggan', 'Siapa yang paling banyak membeli', 'penjualan.view'], 'penjualan-produk' => [SalesByProduct::class, 'Penjualan per produk', 'Produk terlaris dan marginnya', 'penjualan.view'],
            'pembelian-pemasok' => [PurchasesByVendor::class, 'Pembelian per pemasok', 'Total belanja dan ketepatan kirim', 'pembelian.view'], 'kinerja-sales' => [SalesPerformance::class, 'Kinerja sales', 'Target dan pencapaian', 'penjualan.view'],
        ],
        'Stok dan pajak' => [
            'nilai-persediaan' => [StockValue::class, 'Nilai persediaan', 'Jumlah dan nilai per gudang', 'stock.view'], 'umur-stok' => [StockAging::class, 'Umur stok', 'Barang yang lama tidak bergerak', 'stock.view'],
            'ppn' => [ValueAddedTax::class, 'PPN masukan dan keluaran', 'Bahan pelaporan PPN', 'keuangan.view'], 'pph-21' => [IncomeTax::class, 'PPh 21', 'Potongan pajak karyawan', 'gaji.view'],
        ],
    ];

    /** Tombol dan pilihan yang dipakai laporan ini. Turunannya menghapus yang tidak berpengaruh. @var list<'banding'|'bulan'|'cabang'> */
    public const CONTROLS = ['banding', 'bulan', 'cabang'];

    public function __construct(public readonly string $slug, public readonly string $title, protected readonly Scope $scope, protected readonly Request $request) {}

    /** @return list<Table|array> */
    abstract public function blocks(): array;

    public function subtitle(): string
    {
        return $this->scope->label();
    }

    /** @return ?array{0: class-string<self>, 1: string, 2: string, 3: string} */
    public static function find(string $slug): ?array
    {
        return array_merge(...array_values(self::ALL))[$slug] ?? null;
    }

    /** Baris unduhan Excel: semua tabel disambung dari atas ke bawah. @return list<list<string|float|null>> */
    public function export(): array
    {
        $rows = [[$this->title], [$this->subtitle()]];
        $add = function (array $blocks) use (&$add, &$rows) {
            foreach ($blocks as $block) {
                if ($block instanceof Table) {
                    array_push($rows, [], ...$block->title ? [[$block->title]] : [], ...$block->export());
                } elseif (isset($block['grid'])) {
                    array_map($add, $block['grid']);
                } elseif (isset($block['sum'])) {
                    $rows[] = [$block['sum'], $block['value']];
                } elseif (isset($block['summary'])) {
                    array_push($rows, [], ...$block['summary']);
                }
            }
        };
        $add($this->blocks());

        return $rows;
    }

    protected function ledger(): Ledger
    {
        return new Ledger($this->scope->branches);
    }

    protected function company(): string
    {
        return (string) DB::table('companies')->value('name');
    }

    protected static function change(float $now, float $before): string
    {
        return round($before) == 0 ? '-' : round(($now / $before - 1) * 100).'%';
    }
}
