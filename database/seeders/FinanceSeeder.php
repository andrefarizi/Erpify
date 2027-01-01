<?php

namespace Database\Seeders;

use App\Http\Middleware\SetTenant;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Jurnal setahun dari faktur, tagihan, dan pembayaran contoh, ditambah beban bulanan.
 * Saldo awalnya dihitung mundur supaya neraca hari terakhir sama dengan desain.
 */
class FinanceSeeder extends Seeder
{
    /** Saldo akhir akun neraca dalam rupiah, debit positif. */
    private const TARGET = [
        1110 => 842300000, 1120 => 318600000, 1130 => 98400000, 1190 => 25200000, 1200 => 1046800000, 1300 => 3906200000, 1350 => 0, 1400 => 62500000, 1500 => 1860000000, 1590 => -512000000,
        2100 => -1418300000, 2110 => -96700000, 2210 => -67380000, 2220 => -9800000, 2240 => -50820000, 2300 => -600000000, 3100 => -3000000000,
    ];

    /** Laba rugi dua bulan terakhir. Bulan lain mengikuti perbandingan bulan kesebelas. */
    private const PROFIT = [
        10 => ['retur' => 41000000, 'hpp' => 1703450000, 'gaji' => 186400000, 'sewa' => 35000000, 'angkut' => 39800000, 'listrik' => 13900000, 'penyusutan' => 21500000, 'lain' => 8400000, 'jasa_giro' => 1150000, 'bunga' => 6200000, 'pajak' => 40590000],
        11 => ['retur' => 48600000, 'hpp' => 1824900000, 'gaji' => 186400000, 'sewa' => 35000000, 'angkut' => 42300000, 'listrik' => 14200000, 'penyusutan' => 21500000, 'lain' => 9700000, 'jasa_giro' => 1200000, 'bunga' => 6200000, 'pajak' => 50820000],
    ];

    /** Yang nilainya sama setiap bulan. */
    private const FIXED = ['gaji', 'sewa', 'penyusutan', 'bunga'];

    private int $company;

    private int $branch;

    private int $author;

    /** @var array<int, int> kode => id */
    private array $accounts;

    /** @var list<array> tanggal, keterangan, kode akun => jumlah, tabel sumber, id sumber */
    private array $entries = [];

    public function run(): void
    {
        $this->company = DB::table('companies')->value('id');
        $this->branch = DB::table('branches')->where('code', 'MDN')->value('id');
        $this->author = DB::table('users')->where('name', 'Sari Nasution')->value('id');
        $this->accounts = DB::table('accounts')->pluck('id', 'code')->all();
        $first = Sample::today()->startOfMonth()->subMonths(11);
        $manual = [];
        $payroll = DB::table('records')->where('type', 'gaji')->orderBy('doc_date')->pluck('id')->all();
        for ($m = 0; $m < 12; $m++) {
            $month = $first->copy()->addMonths($m);
            $this->trade($month);
            $profit = $this->profit($m);
            $end = $m === 11 ? Sample::today() : $month->copy()->endOfMonth();
            $this->goods($month, $profit, $m === 11);
            [$salary, $costs] = [$this->costs($profit, $month)[0], array_slice($this->costs($profit, $month), 1)];
            $this->entries[] = [$end->toDateString(), $salary[0].' '.$month->translatedFormat('F Y'), $salary[1], 'records', $payroll[$m]];
            if ($m === 11) {
                $manual = $this->manual($month, $costs);
            } else {
                foreach ($costs as [$text, $lines]) {
                    $this->entries[] = [$end->toDateString(), $text.' '.$month->translatedFormat('F'), $lines, null];
                }
                $this->close($month);
            }
        }
        $this->opening($first, $manual);
        usort($this->entries, fn ($a, $b) => [$a[0], $a[3] === 'closing'] <=> [$b[0], $b[3] === 'closing']);
        foreach ($this->entries as $entry) {
            $this->insert(...$entry);
        }
        $this->documents($manual);
    }

    private function profit(int $m): array
    {
        $ratio = TradeSeeder::SALES[$m] / TradeSeeder::SALES[10];

        return self::PROFIT[$m] ?? array_combine(array_keys(self::PROFIT[10]), array_map(fn ($v, $k) => in_array($k, self::FIXED, true) ? $v : round($v * $ratio, -3), self::PROFIT[10], array_keys(self::PROFIT[10])));
    }

    /** Satu jurnal untuk setiap faktur, tagihan, dan pembayaran, sama seperti yang dibuat database saat dokumennya diposting. */
    private function trade(Carbon $month): void
    {
        $net = fn (float $sum) => round($sum / 1.11, 2);
        $kinds = [
            'faktur' => ['Faktur', fn ($sum) => [1200 => $sum, 4100 => -$net($sum), 2210 => round($net($sum) - $sum, 2)]],
            'tagihan-pemasok' => ['Tagihan', fn ($sum) => [2110 => $net($sum), 2210 => round($sum - $net($sum), 2), 2100 => -$sum]],
            'uang-masuk' => ['Uang masuk', fn ($sum, $bank) => [$bank => $sum, 1200 => -$sum]],
            'pembayaran' => ['Pembayaran', fn ($sum, $bank) => [2100 => $sum, $bank => -$sum]],
        ];
        foreach ($kinds as $type => [$text, $lines]) {
            $rows = DB::table('records')->where('type', $type)->whereIn('status', in_array($type, ['faktur', 'tagihan-pemasok'], true) ? ['approved', 'posted'] : ['posted'])
                ->whereBetween('doc_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->orderBy('id')->selectRaw("id, number, party, amount, doc_date, data->>'rekening' as bank")->get();
            foreach ($rows as $r) {
                $this->entries[] = [$r->doc_date, "$text $r->number, $r->party", $lines((float) $r->amount, ['BCA Operasional' => 1110, 'Mandiri Penjualan' => 1120, 'Kas kecil' => 1190][$r->bank] ?? 1110), 'records', $r->id];
            }
        }
    }

    /** Retur dan harga pokok barang yang dikirim, dibagi rata menurut surat jalannya. */
    private function goods(Carbon $month, array $profit, bool $daily): void
    {
        $last = $daily ? Sample::today() : $month->copy()->endOfMonth();
        $this->entries[] = [$last->toDateString(), 'Retur penjualan', [4190 => $profit['retur'], 2210 => round($profit['retur'] * 0.11, 2), 1200 => -round($profit['retur'] * 1.11, 2)], null];
        $days = $daily ? DB::table('records')->where('type', 'surat-jalan')->whereIn('status', ['approved', 'posted'])->where('doc_date', '>=', $month->toDateString())->groupBy('doc_date')->orderBy('doc_date')->selectRaw('doc_date, count(*) as n')->pluck('n', 'doc_date')->all() : [$last->toDateString() => 1];
        $left = $profit['hpp'];
        $total = array_sum($days);
        foreach ($days as $day => $n) {
            $value = $day === array_key_last($days) ? $left : round($profit['hpp'] * $n / $total, -2);
            $left -= $value;
            $this->entries[] = [$day, $daily ? "Pengiriman, $n surat jalan" : 'Harga pokok barang terkirim', [5100 => $value, 1300 => -$value], null];
        }
        // Uang penjualan dikumpulkan ke BCA, lalu sebagian dipindah ke rekening gaji dan kas kecil.
        $in = DB::table('records')->where(['type' => 'uang-masuk', 'status' => 'posted'])->where('data->rekening', 'Mandiri Penjualan')->whereBetween('doc_date', [$month->toDateString(), $last->toDateString()])->sum('amount');
        $this->entries[] = [$last->toDateString(), 'Pindah dari Mandiri Penjualan ke BCA Operasional', [1110 => round($in * 0.96, -5), 1120 => -round($in * 0.96, -5)], null];
        $this->entries[] = [$month->copy()->addDays(23)->toDateString(), 'Isi rekening gaji dan kas kecil', [1130 => 190000000, 1190 => 45000000, 1110 => -235000000], null];
    }

    /** @return list<array{0: string, 1: array<int, float>}> beban bulanan dengan akun lawannya */
    private function costs(array $p, Carbon $month): array
    {
        $variance = (float) DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->whereIn('l.account_id', [$this->accounts[5351], $this->accounts[5352]])
            ->whereBetween('j.entry_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->sum(DB::raw('l.debit - l.credit'));
        $other = round($p['lain'] - $variance, 2); // selisih stok juga masuk ke beban lain, sisa kasnya dipakai menyetor pajak

        return [
            ['Gaji karyawan', [5200 => $p['gaji'], 1130 => -$p['gaji']]], ['Sewa gudang dan kantor', [5310 => $p['sewa'], 1110 => -$p['sewa']]], ['Ongkos angkut dan BBM', [5320 => $p['angkut'], 1110 => -$p['angkut']]],
            ['Listrik, air, dan internet', [5330 => $p['listrik'], 1110 => -$p['listrik']]], ['Penyusutan aset', [5340 => $p['penyusutan'], 1590 => -$p['penyusutan']]], ['Belanja kas kecil', array_filter([5350 => $other, 2210 => round($variance, 2), 1190 => -$p['lain']])],
            ['Jasa giro', [1400 => $p['jasa_giro'], 4900 => -$p['jasa_giro']]], ['Cicilan pinjaman bank', [5800 => $p['bunga'], 2300 => 12000000 - $p['bunga'], 1110 => -12000000]], ['Pajak penghasilan', [5900 => $p['pajak'], 2240 => -$p['pajak']]],
        ];
    }

    /** Beban bulan terakhir dicatat sebagai jurnal umum, lengkap dengan dokumennya. */
    private function manual(Carbon $month, array $costs): array
    {
        $days = [2, 20, 21, 27, 24, 25, 25, 27];
        $out = [];
        foreach ($costs as $i => [$text, $lines]) {
            $out[] = [$month->copy()->addDays($days[$i])->toDateString(), $text.' '.$month->translatedFormat('F'), $lines];
        }
        $out[] = [$month->copy()->addDays(8)->toDateString(), 'Pembelian rak gudang', [1500 => 28500000, 1110 => -28500000]];

        return $out;
    }

    /** Menutup akun laba rugi satu bulan ke Laba ditahan. */
    private function close(Carbon $month): void
    {
        $sum = [];
        foreach ($this->entries as [$date, , $lines]) {
            foreach (str_starts_with($date, $month->format('Y-m')) ? $lines : [] as $code => $amount) {
                $code >= 4000 && $sum[$code] = ($sum[$code] ?? 0) + $amount;
            }
        }
        foreach ($this->posted($month) as $code => $amount) {
            $code >= 4000 && $sum[$code] = ($sum[$code] ?? 0) + $amount;
        }
        $lines = array_map(fn ($v) => -round($v, 2), array_filter($sum, fn ($v) => round($v, 2) !== 0.0));
        $this->entries[] = [$month->copy()->endOfMonth()->toDateString(), 'Tutup buku '.$month->translatedFormat('F Y'), $lines + [3200 => round(array_sum($sum), 2)], 'closing'];
    }

    /** Saldo awal = saldo akhir di desain dikurangi semua pergerakan setahun. Selisihnya masuk ke Laba ditahan. */
    private function opening(Carbon $first, array $manual): void
    {
        $moved = $this->posted();
        foreach ([...$this->entries, ...$manual] as $entry) {
            foreach ($entry[2] as $code => $amount) {
                $moved[$code] = ($moved[$code] ?? 0) + $amount;
            }
        }
        $lines = [];
        foreach (self::TARGET as $code => $target) {
            $lines[$code] = round($target - ($moved[$code] ?? 0), 2);
        }
        $lines[3200] = -round(array_sum($lines), 2);
        $this->entries[] = [$first->toDateString(), 'Saldo awal tahun', array_filter($lines), null];
    }

    /** Jurnal yang sudah dibuat database dari penerimaan dan penyesuaian stok. */
    private function posted(?Carbon $month = null): array
    {
        return DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')
            ->when($month, fn ($q) => $q->whereBetween('j.entry_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()]))
            ->groupBy('a.code')->selectRaw('a.code, sum(l.debit - l.credit) as total')->pluck('total', 'code')->map(floatval(...))->all();
    }

    private function insert(string $date, string $text, array $lines, ?string $source, ?int $sourceId = null): void
    {
        $id = DB::table('journal_entries')->insertGetId(['company_id' => $this->company, 'branch_id' => $this->branch, 'entry_date' => $date, 'description' => $text, 'source_type' => $source, 'source_id' => $sourceId, 'number' => '', 'created_by' => $this->author]);
        DB::table('journal_lines')->insert(array_map(fn ($code, $v) => ['company_id' => $this->company, 'entry_id' => $id, 'account_id' => $this->accounts[$code], 'debit' => max(0, round($v, 2)), 'credit' => max(0, -round($v, 2))], array_keys($lines), $lines));
    }

    private function documents(array $manual): void
    {
        $doc = Modules::documents()['jurnal-umum'];
        $names = DB::table('accounts')->pluck('name', 'code');
        usort($manual, fn ($a, $b) => $a[0] <=> $b[0]);
        $today = Sample::today()->toDateString();
        $manual = [...$manual, ...array_map(fn ($d) => [$today, ...$d, true], [['Selisih pembulatan kas kecil', [5350 => 12500, 1190 => -12500]], ['Koreksi beban telepon', [5330 => 275000, 5350 => -275000]], ['Uang muka sewa gudang', [1400 => 17500000, 1110 => -17500000]], ['Iuran asosiasi grosir', [5350 => 650000, 1190 => -650000]]])];
        foreach ($manual as $entry) {
            [$date, $text, $lines, $draft] = $entry + [3 => false];
            SetTenant::use($this->company, $this->author);
            $total = array_sum(array_filter($lines, fn ($v) => $v > 0));
            $id = DB::table('records')->insertGetId([
                'branch_id' => $this->branch, 'type' => $doc->type, 'prefix' => 'JV', 'doc_date' => $date, 'party' => $text, 'amount' => $total,
                'data' => json_encode(['tanggal' => $date, 'keterangan' => $text, 'cabang' => 'Medan', 'sumber' => 'Manual', 'debit' => $total, 'kredit' => $total], JSON_UNESCAPED_UNICODE),
            ]);
            DB::table('record_lines')->insert(array_map(fn ($code, $v) => ['doc_id' => $id, 'data' => json_encode(['akun' => "$code $names[$code]", 'keterangan' => $text, $v > 0 ? 'debit' : 'kredit' => abs($v)], JSON_UNESCAPED_UNICODE)], array_keys($lines), $lines));
            $draft || DB::table('records')->where('id', $id)->update(['status' => 'posted']);
        }
    }
}
