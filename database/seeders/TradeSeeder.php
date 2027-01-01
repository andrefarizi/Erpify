<?php

namespace Database\Seeders;

use App\Documents\DocumentType;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Faktur, tagihan, dan pembayarannya selama setahun. Setiap faktur yang lunas punya satu pembayaran dengan nilai yang sama,
 * dan sisa piutang serta hutangnya sama dengan tabel umur di desain.
 */
class TradeSeeder extends Seeder
{
    /** Penjualan bersih tiap bulan dalam juta rupiah, bulan terakhir di ujung kanan. */
    public const SALES = [1650, 1575, 2215, 1895, 1760, 1935, 2040, 1980, 2110, 2170, 2239, 2418.6];

    /** Pembayaran ke pemasok tiap bulan dalam juta rupiah. */
    public const PAID = [1280, 1235, 1690, 1450, 1390, 1500, 1565, 1638, 1747, 1711, 1820, 1872.3];

    public const RECEIVED_LAST = 2286.4;

    /** Nama => [belum jatuh tempo, [hari lewat, nilai], ...] dalam juta. Daftar berisi nilai tiap dokumen. */
    private const RECEIVABLE = [
        'Koperasi Harapan' => [[62.1, 48.6, 41.3, 32.2], [12, 38.2], [21, 24.2], [44, 31.08]],
        'Minimarket Simpang Pos' => [[18.72, 71.4, 52.48], [9, 26.1], [17, 22.2]],
        'Grosir Padang Bulan' => [[118.5], [6, 40.3], [25, 35.2], [51, 47.82]],
        'Kedai Kopi Lintong' => [[31.08, 9.4, 12.6, 15.2, 16.82, 11.3]],
        'Toko Amanah' => [[24.3, 18.4], [72, 32.6]],
        '*' => [[10.86135, 4.86, 9.2, 6.4, 5.1, 7.8, 3.9, 4.7, 6.2, 5.6, 4.4, 3.8, 7.1, 5.2, 4.1, 6.9, 3.3, 5.8, 4.6, 7.3, 2.8, 5.4, 4.2, 6.1, 3.7, 3.5, 7.17865], [97, 8.2], [118, 6.5]],
    ];

    private const PAYABLE = [
        'PT Minyak Sawit Asri' => [[41.8, 370.8], [11, 52.4], [19, 31.8]],
        'CV Kopi Sidikalang' => [[96.2, 21.3564, 61.3, 54.8, 48.2, 36.5436]],
        'PT Gula Deli Makmur' => [[64.2, 82, 58.7], [8, 33.1], [22, 25.4]],
        'UD Beras Tanjung' => [[81.5, 61.2], [41, 39.5]],
        'CV Kemasan Prima' => [[9.86, 54.44]],
        '*' => [[13.3836, 5.94, 9.1, 7.8, 8.4, 6.2, 7.5, 5.8, 9.6, 6.4, 7.2, 5.8764]],
    ];

    /** Penjualan bulan terakhir per produk: nilai dalam juta, harga satuan. Sisanya dibagi ke barang lain. */
    private const SOLD = ['KOP-250' => [752.4, 27500], 'BRS-005' => [385.54, 74000], 'MNY-001' => [340.2, 18000], 'KOP-1000' => [298.48, 266500], 'GUL-500' => [212.17, 49000]];

    /** @var array<string, float> kode => nilai yang belum masuk faktur */
    private array $left = [];

    private int $company;

    private int $branch;

    private Carbon $today;

    private Carbon $month;

    private array $users;

    public function run(): void
    {
        mt_srand(28);
        $this->company = DB::table('companies')->value('id');
        $this->branch = DB::table('branches')->where('code', 'MDN')->value('id');
        $this->users = DB::table('users')->pluck('id', 'name')->all();
        $this->today = Sample::today();
        $this->month = $this->today->copy()->startOfMonth();
        $customers = DB::table('partners')->where('is_customer', true)->whereNotIn('name', ['Pelanggan umum', 'Warung Bu Tini', ...array_keys(self::RECEIVABLE)])->orderBy('id')->pluck('name')->all();
        $vendors = ['CV Teh Simalungun', 'UD Garam Belawan', 'PT Plastik Andalas', ...DB::table('partners')->where(['is_vendor' => true, 'is_active' => true])->orderByDesc('id')->limit(12)->pluck('name')];

        foreach (['records', 'record_lines'] as $table) {
            DB::statement("alter table $table disable trigger user");
        }
        $sales = Sample::read('penjualan')['documents'];
        $finance = Sample::read('keuangan')['documents'];
        $target = array_map(fn ($m) => $m * 1.11, self::SALES);
        $invoices = $this->open(self::RECEIVABLE, $customers, ['10.86135' => 'Toko Berkah Jaya', '4.86' => 'RM Pagaruyung', '2.8' => 'Warung Bu Tini']);
        [$invoices, $receipts] = $this->settled($invoices, $target, null, self::RECEIVED_LAST, [96, 69, 17], $this->weights($customers), $sales['faktur']['rows'], $finance['uang-masuk']['rows'], 'pelanggan');
        $numbers = $this->write('faktur', $invoices, $sales['faktur']['rows'], ['jatuh_tempo', 'pelanggan', 'tanggal_faktur']);
        $this->write('uang-masuk', $receipts, $finance['uang-masuk']['rows'], ['pelanggan', 'tanggal_terima'], $numbers);

        $bills = $this->open(self::PAYABLE, $vendors, ['5.94' => 'PT Plastik Andalas']);
        $bought = array_map(fn ($m) => $m * 1.02, self::PAID);
        [$bills, $payments] = $this->settled($bills, null, self::PAID, self::PAID[11], [53, 41, 9], array_merge(...array_fill(0, 2, [...array_slice(array_keys(self::PAYABLE), 0, -1), ...array_slice($vendors, 0, 9)])), $finance['tagihan-pemasok']['rows'], $finance['pembayaran']['rows'], 'pemasok');
        $numbers = $this->write('tagihan-pemasok', $bills, $finance['tagihan-pemasok']['rows'], ['jatuh_tempo', 'pemasok']);
        $this->write('pembayaran', $payments, $finance['pembayaran']['rows'], ['pemasok', 'tanggal_bayar'], $numbers);
        foreach (['records', 'record_lines'] as $table) {
            DB::statement("alter table $table enable trigger user");
        }
        $this->partners();
    }

    /** Dokumen yang belum lunas, langsung dari tabel umur. Nilai yang ada di $named milik mitra tertentu. */
    private function open(array $table, array $others, array $named): array
    {
        $out = [];
        $n = 0;
        foreach ($table as $name => $groups) {
            foreach ($groups as $i => $group) {
                foreach ($i === 0 ? $group : [$group[1]] as $k => $amount) {
                    $due = $i === 0 ? $this->today->copy()->addDays($amount < 100 && $k < 1 && $name !== '*' ? 1 + $n % 3 : 8 + ($n * 5) % 20) : $this->today->copy()->subDays($group[0]);
                    $who = $name !== '*' ? $name : ($named[(string) $amount] ?? $others[$n % count($others)]);
                    $out[] = ['party' => $who, 'amount' => round($amount * 1e6), 'due' => $due, 'date' => $due->copy()->subDays(30)->min($this->today->copy()->subDays(1 + $n % 9)), 'paid' => false];
                    $n++;
                }
            }
        }

        return $out;
    }

    /**
     * Melengkapi dokumen terbuka dengan yang sudah lunas beserta pembayarannya.
     *
     * @param  ?array  $issued  nilai dokumen terbit tiap bulan, atau null bila yang diketahui nilai pembayarannya
     * @param  array{0: int, 1: int, 2: int}  $counts  jumlah dokumen dan pembayaran di bulan terakhir, serta dokumen lunas per bulan sebelumnya
     */
    private function settled(array $open, ?array $issued, ?array $paid, float $received, array $counts, array $names, array $samples, array $sampleReceipts, string $who): array
    {
        $docs = $open;
        $receipts = [];
        $inMonth = fn (Carbon $d) => ($d->year - $this->month->year) * 12 + $d->month - $this->month->month;
        $sum = fn (array $list) => array_sum(array_column($list, 'amount'));
        // Pembayaran contoh yang sudah masuk ikut dihitung, supaya jumlah bulan ini tepat.
        $known = array_sum(array_map(fn ($r) => $r['status'] === 'posted' ? $r['amount'] : 0, $sampleReceipts));
        $sampleTotal = array_sum(array_map(fn ($r) => in_array($r['status'], ['approved', 'posted'], true) ? $r['amount'] : 0, $samples));
        $sampleOpen = array_filter($samples, fn ($r) => $r['status'] === 'approved');
        // Dokumen contoh yang belum lunas sudah ada di tabel umur, jadi tidak dibuat dua kali.
        foreach ($sampleOpen as $r) {
            foreach ($docs as $i => $d) {
                if ($d['amount'] === (float) ($r['data']['sisa'] ?? $r['amount']) && $d['party'] === ($r['data'][$who] ?? '')) {
                    unset($docs[$i]);
                    break;
                }
            }
        }
        $docs = array_values($docs);
        $openLast = array_filter($docs, fn ($d) => $inMonth($d['date']) === 0);
        $freshCount = max(4, $counts[0] - count($openLast));
        $carried = $counts[1] - $freshCount; // dokumen bulan lalu yang dibayar bulan ini
        if ($issued) {
            $fresh = $issued[11] * 1e6 - $sum($openLast) - $sampleTotal;
        } else {
            $fresh = ($received * 1e6 - $known) * ($carried > 0 ? $freshCount / $counts[1] : 1);
        }
        if ($carried < 1) {
            $carried = 1;
            $freshCount = $counts[1] - 1;
        }
        $last = $received * 1e6 - $known - $fresh;
        if ($last < 0) {
            $fresh = $received * 1e6 - $known - ($last = 40e6);
        }
        $pay = function (string $party, float $amount, Carbon $date, Carbon $paidOn) use (&$docs, &$receipts) {
            $docs[] = ['party' => $party, 'amount' => $amount, 'date' => $date, 'due' => $date->copy()->addDays(30), 'paid' => true];
            $receipts[] = ['party' => $party, 'amount' => $amount, 'date' => $paidOn, 'doc' => array_key_last($docs)];
        };
        foreach ($this->split($fresh, $freshCount) as $i => $amount) {
            $day = intdiv($i * 23, $freshCount);
            $pay($names[$i % count($names)], $amount, $this->month->copy()->addDays($day), $this->month->copy()->addDays(min(23, $day + 2 + $i % 7)));
        }
        foreach ($this->split($last, $carried) as $i => $amount) {
            $pay($names[($i * 3 + 1) % count($names)], $amount, $this->month->copy()->subDays(6 + $i % 20), $this->month->copy()->addDays(1 + $i % 14));
        }
        for ($m = 0; $m < 11; $m++) {
            $start = $this->month->copy()->subMonths(11 - $m);
            $total = $issued
                ? $issued[$m] * 1e6 - $sum(array_filter($docs, fn ($d) => $inMonth($d['date']) === $m - 11))
                : $paid[$m] * 1e6;
            foreach ($this->split(max(10e6, $total), $counts[2]) as $i => $amount) {
                $date = $start->copy()->addDays(intdiv($i * 24, $counts[2]));
                $pay($names[($i * 5 + $m) % count($names)], $amount, $date, $date->copy()->addDays(8 + ($i * 7) % 20)->min($this->month->copy()->subDay()));
            }
        }

        return [$docs, $receipts];
    }

    /** Membagi nilai menjadi beberapa dokumen yang tidak sama besar, jumlahnya tetap tepat. */
    private function split(float $total, int $count): array
    {
        $weights = array_map(fn () => mt_rand(45, 155), range(1, $count));
        $sum = array_sum($weights);
        $out = array_map(fn ($w) => round($total * $w / $sum, -2), $weights);
        $out[0] += round($total - array_sum($out), 2);

        return $out;
    }

    /** Pelanggan besar lebih sering muncul. */
    private function weights(array $customers): array
    {
        $out = [];
        for ($i = 0; $i < 48; $i++) {
            $out[] = match (true) {
                $i % 4 === 0 => 'Toko Berkah Jaya', $i % 9 === 1 => 'Minimarket Simpang Pos', $i % 16 === 2 => 'Koperasi Harapan', default => $customers[$i * 5 % count($customers)]
            };
        }

        return $out;
    }

    /**
     * Menulis dokumen langsung dalam status akhirnya, diurutkan menurut tanggal supaya nomornya berurutan.
     *
     * @return array<int, array{0: string, 1: string, 2: float}> urutan dokumen => nomor, jatuh tempo, nilai
     */
    private function write(string $type, array $docs, array $samples, array $keys, array $numbers = []): array
    {
        $doc = Modules::documents()[$type];
        uasort($docs, fn ($a, $b) => $a['date'] <=> $b['date']);
        $prefix = $doc->config['prefix'];
        $who = $doc->config['party'];
        $lines = $samples[0]['lines'] ?? [];
        $author = $this->users[$type === 'faktur' ? 'Lestari Ginting' : 'Sari Nasution'];
        $sequence = $out = $rows = [];
        foreach ($docs as $i => $d) {
            $period = $d['date']->format('Y/m');
            $sequence[$period] = ($sequence[$period] ?? 0) + 1;
            $number = sprintf('%s/MDN/%s/%05d', $prefix, $period, $sequence[$period]);
            $data = [$who => $d['party']] + match ($type) {
                'faktur' => ['tanggal_faktur' => $d['date']->toDateString(), 'jatuh_tempo' => $d['due']->toDateString(), 'faktur_pajak' => sprintf('010.%03d-26.%08d', $i % 900 + 100, $i * 7919 % 99999999)],
                'tagihan-pemasok' => ['jatuh_tempo' => $d['due']->toDateString(), 'pencocokan' => 'Cocok', 'faktur_pemasok' => strtoupper(substr(preg_replace('/^(CV|PT|UD) /', '', $d['party']), 0, 2)).'-'.(1000 + $i)],
                'uang-masuk' => ['tanggal_terima' => $d['date']->toDateString(), 'rekening' => $i % 5 ? 'Mandiri Penjualan' : 'BCA Operasional', 'cara_bayar' => 'Transfer'],
                'pembayaran' => ['tanggal_bayar' => $d['date']->toDateString(), 'rekening' => 'BCA Operasional', 'cara_bayar' => 'Transfer bank', 'tagihan' => 1],
            };
            $fresh = $type === 'faktur' && $d['date']->gte($this->month);
            [$body, $amount] = $fresh ? [$this->goods($d['amount'] / 1.11), $d['amount']] : (isset($d['doc']) ? [[$this->paymentLine($type, $numbers[$d['doc']], $d['amount'])], $d['amount']] : Sample::scale($doc, $data, $lines, $d['amount']));
            $paid = isset($d['doc']) ? 0 : ($d['paid'] ? $amount : 0);
            $rows[] = [$this->row($doc, $number, $d['date'], isset($d['doc']) || $d['paid'] ? 'posted' : 'approved', $d['party'], $amount, $data, $paid, $author), $body];
            $out[$i] = [$number, $d['due'] ?? null ? $d['due']->toDateString() : null, $amount];
        }
        foreach (array_reverse($samples) as $i => $r) {
            $data = Sample::shift($r['data']);
            $date = $data[$doc->config['date'] ?? ''] ?? null;
            $date = $date ? Carbon::parse($date) : $this->today->copy()->subDays(7 - $i);
            $paid = match (true) {
                $r['status'] === 'posted' && in_array($type, ['faktur', 'tagihan-pemasok'], true) => $r['amount'],
                ($r['stage'] ?? '') === 'Dibayar sebagian' => $r['amount'] - $data['sisa'],
                default => 0,
            };
            unset($data['sisa']);
            $body = $numbers ? [$this->paymentLine($type, $numbers[array_keys($numbers)[$i * 3]], $r['amount'])] : Sample::scale($doc, $data, $r['lines'] ?? $lines, $r['amount'])[0];
            $row = $this->row($doc, $r['number'], $date, $r['status'], $data[$who], $r['amount'], $data, $paid, $author);
            $row['number'] = sprintf('%s/MDN/%s/%s', $prefix, $this->month->format('Y/m'), substr($r['number'], -5));
            $row['stage'] = ($r['stage'] ?? '') === 'Dibayar sebagian' ? $r['stage'] : null;
            $rows[] = [$row, $body];
        }
        foreach ($rows as [$row, $body]) {
            $id = DB::table('records')->insertGetId($row);
            DB::table('record_lines')->insert(array_map(fn ($l) => ['doc_id' => $id, 'data' => json_encode(Sample::shift($l), JSON_UNESCAPED_UNICODE)], $body));
        }
        $sequence[$this->month->format('Y/m')] = (int) substr($samples[0]['number'], -5);
        foreach ($sequence as $period => $n) {
            DB::table('document_sequences')->insert(['company_id' => $this->company, 'branch_id' => $this->branch, 'doc_type' => $prefix, 'period' => $period, 'last_number' => $n]);
        }

        return $out;
    }

    /** Dua atau tiga barang yang jatahnya paling banyak tersisa, sampai jumlahnya sama dengan nilai faktur sebelum PPN. */
    private function goods(float $net): array
    {
        $products = once(fn () => DB::table('products')->get(['sku', 'name', 'price', 'data'])->keyBy('sku'));
        $others = once(fn () => DB::table('products')->where('is_active', true)->where('id', '>', 30)->where('price', '>', 20000)->orderBy('id')->pluck('sku')->all());
        $this->left = $this->left ?: array_map(fn ($s) => $s[0] * 1e6, self::SOLD) + ['*' => 429.81e6];
        arsort($this->left);
        $pick = array_slice(array_filter($this->left, fn ($v) => $v > 0), 0, 3) ?: ['*' => $net];
        $sum = array_sum($pick);
        $rest = round($net, 2);
        $lines = [];
        foreach (array_keys($pick) as $i => $key) {
            $value = $i === count($pick) - 1 ? $rest : round($net * $pick[$key] / $sum, -2);
            $this->left[$key] -= $value;
            $rest = round($rest - $value, 2);
            $p = $products[$key === '*' ? $others[mt_rand(0, count($others) - 1)] : $key];
            $qty = max(1, round($value / (self::SOLD[$key][1] ?? (float) $p->price)));
            $lines[] = ['barang' => $p->name, 'sku' => $p->sku, 'satuan' => json_decode($p->data)->satuan_dasar ?? 'Pcs', 'jumlah' => $qty, 'harga' => round($value / $qty, 2), 'total' => $value];
        }

        return $lines;
    }

    private function paymentLine(string $type, array $doc, float $amount): array
    {
        $key = $type === 'uang-masuk' ? 'faktur' : 'tagihan';

        return [$key => $doc[0], 'jatuh_tempo' => $doc[1], "sisa_$key" => $amount, 'dibayar' => $amount];
    }

    private function row(DocumentType $doc, string $number, Carbon $date, string $status, string $party, float $amount, array $data, float $paid, int $author): array
    {
        return [
            'company_id' => $this->company, 'branch_id' => $this->branch, 'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'number' => $number, 'doc_date' => $date->toDateString(), 'status' => $status, 'party' => $party, 'amount' => $amount, 'paid' => $paid,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'created_by' => $author, 'void_date' => $status === 'void' ? $date->toDateString() : null, 'void_reason' => $status === 'void' ? 'Salah rekening tujuan' : null,
        ];
    }

    /** Sisa hutang dan piutang di data induk mitra mengikuti dokumennya. */
    private function partners(): void
    {
        foreach (['faktur' => ['piutang', 'is_customer'], 'tagihan-pemasok' => ['hutang', 'is_vendor']] as $type => [$key, $flag]) {
            DB::update("update partners p set data = jsonb_set(p.data, '{{$key}}', to_jsonb(coalesce((select round(sum(amount - paid)) from records r where r.type = ? and r.party = p.name and r.status = 'approved'), 0))) where $flag", [$type]);
        }
        DB::update("update partners set data = jsonb_set(data, '{terpakai}', to_jsonb(round((data->>'piutang')::numeric / nullif((data->>'batas_kredit')::numeric, 0) * 100) || '%')) where is_customer and data->>'batas_kredit' is not null");
    }
}
