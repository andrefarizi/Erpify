<?php

namespace Database\Seeders;

use App\Documents\Approvals;
use App\Documents\DocumentType;
use App\Http\Middleware\SetTenant;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Data induk dan dokumen umum contoh: delapan dokumen terbaru tiap jenis, ditambah riwayat bulan-bulan sebelumnya. */
class RecordSeeder extends Seeder
{
    /** Status yang dilewati sampai status akhirnya. Draf yang sudah bernomor pernah diajukan lalu dikembalikan. */
    private const PATHS = [
        'draft' => ['submitted', 'draft'], 'submitted' => ['submitted'], 'approved' => ['submitted', 'approved'], 'rejected' => ['submitted', 'rejected'],
        'posted' => ['submitted', 'approved', 'posted'], 'void' => ['submitted', 'approved', 'void'],
    ];

    /** Jumlah dokumen bertanggal hari ini untuk jenis yang tidak punya tab Hari ini. */
    private const DAILY = ['surat-jalan' => 6, 'rencana-muat' => 5];

    /** Jenis yang dibuat TradeSeeder dan FinanceSeeder karena nilainya harus saling cocok. */
    private const ELSEWHERE = ['faktur', 'uang-masuk', 'tagihan-pemasok', 'pembayaran', 'jurnal-umum'];

    private int $company;

    private int $branch;

    /** @var array<string, int> nama => id */
    private array $users;

    public function run(): void
    {
        $this->company = DB::table('companies')->value('id');
        $this->branch = DB::table('branches')->where('code', 'MDN')->value('id');
        $this->users = DB::table('users')->pluck('id', 'name')->all();
        $documents = Modules::documents();
        // Nilai stok dan jurnalnya diringkas StockSeeder dan FinanceSeeder, jadi tidak diposting satu per satu.
        DB::statement('alter table records disable trigger post');

        foreach (array_keys(Modules::all()) as $module) {
            $sample = Sample::read($module);
            foreach ($sample['masters'] ?? [] as $type => $rows) {
                $this->entries($type, $rows);
            }
            foreach ($sample['documents'] ?? [] as $type => $set) {
                if ($documents[$type]->isRecord && ! in_array($type, self::ELSEWHERE, true)) {
                    $this->history($documents[$type], $set);
                    foreach (array_reverse($set['rows']) as $i => $row) {
                        $age = count($set['rows']) - 1 - $i;
                        $recent = $age < $this->todayCount($documents[$type], $set);
                        $this->document($documents[$type], ($recent ? ['date' => '2026-12-28'] : []) + $row + ['lines' => $set['rows'][0]['lines'] ?? []], $recent ? 0 : $age);
                    }
                }
            }
        }
        $this->cashier();
        DB::statement('alter table records enable trigger post');
        $this->employees();
        SetTenant::use($this->company, $this->users['Dimas Prakoso']);
    }

    /** Semua pengguna juga karyawan. Yang belum ada di data contoh dilengkapi di sini. */
    private function employees(): void
    {
        $have = DB::table('entries')->where('type', 'karyawan')->pluck('name')->all();
        $people = DB::table('users as u')->join('user_roles as ur', 'ur.user_id', 'u.id')->join('roles as r', 'r.id', 'ur.role_id')->leftJoin('branches as b', 'b.id', 'ur.branch_id')->whereNotIn('u.name', [...$have, 'Budi Karo'])->orderBy('u.id')->get(['u.name', 'u.email', 'r.name as role', 'b.name as branch']);
        foreach ($people as $i => $p) {
            DB::table('entries')->insert(['type' => 'karyawan', 'code' => sprintf('KAR-%03d', $i + 101), 'name' => $p->name, 'data' => json_encode(['ket' => $p->role, 'jabatan' => $p->role, 'nik' => sprintf('TRG-%03d', $i + 31), 'cabang' => $p->branch ?? 'Medan', 'email' => $p->email, 'mulai' => Sample::today()->subDays(200 + $i * 53)->toDateString(), 'kontrak' => $i % 3 ? 'Kontrak' : 'Tetap', 'shift' => 'Pagi, 07.00 sampai 15.00'])]);
        }
    }

    private function entries(string $type, array $rows): void
    {
        $master = Modules::masters()[$type] ?? null;
        if (! $master?->isEntry) {
            return;
        }
        foreach ($rows as $i => $row) {
            $stage = $row['stage'] ?? null;
            DB::table('entries')->insertOrIgnore([
                'type' => $type, 'code' => $row['code'] ?? sprintf('%s-%03d', $master->config['prefix'], $i + 1), 'name' => $row['name'], 'is_active' => $stage !== 'Nonaktif',
                'data' => json_encode(Sample::shift($row['data']) + ($stage && $stage !== 'Nonaktif' ? ['stage' => $stage] : []), JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    private function document(DocumentType $doc, array $row, int $age): void
    {
        $data = Sample::shift($row['data']);
        $date = $data[$doc->config['date'] ?? ''] ?? Sample::shift($row['date'] ?? '') ?: Sample::today()->subDays($age)->toDateString();
        $number = self::number($row);
        $month = Sample::today()->startOfMonth();
        if ($number > 0) {
            // Nomor berikutnya dipasang supaya sama dengan contohnya, dan tanggalnya harus di bulan nomor itu.
            $date = max($date, $month->toDateString());
            DB::table('document_sequences')->updateOrInsert(['branch_id' => $this->branch, 'doc_type' => $doc->config['prefix'], 'period' => $month->format('Y/m')], ['company_id' => $this->company, 'last_number' => $number - 1]);
        } else {
            $date = min($date, $month->copy()->subDays(1 + $age)->toDateString());
        }
        $author = $this->users[$data['karyawan'] ?? $data['kasir'] ?? $data['petugas'] ?? $data['dibuat_oleh'] ?? ''] ?? $this->users['Sari Nasution'];
        SetTenant::use($this->company, $author);
        $id = DB::table('records')->insertGetId([
            'branch_id' => $this->branch, 'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'doc_date' => min($date, Sample::today()->toDateString()),
            'party' => $this->party($doc, $data), 'amount' => $row['amount'] ?? null, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);
        [$lines] = Sample::scale($doc, $data, $row['lines'], $row['amount'] ?? null);
        DB::table('record_lines')->insert(array_map(fn ($l) => ['doc_id' => $id, 'data' => json_encode((object) Sample::shift($l), JSON_UNESCAPED_UNICODE)], $lines ?: [[]]));
        foreach (self::PATHS[$row['status']] as $step) {
            SetTenant::use($this->company, in_array($step, ['approved', 'rejected'], true) ? $this->users[$author === $this->users['Dimas Prakoso'] ? 'Hendra Lim' : 'Dimas Prakoso'] : $author);
            DB::table('records')->where('id', $id)->update(['status' => $step] + ($step === 'void' ? ['void_date' => Sample::today()->toDateString(), 'void_reason' => 'Dibatalkan atas permintaan pemohon'] : []));
        }
        if ($row['status'] === 'submitted') {
            app(Approvals::class)->start($doc, $id);
        }
        if (isset($row['stage'])) {
            DB::table('records')->where('id', $id)->update(['stage' => $row['stage']]);
        }
    }

    /**
     * Dokumen lama supaya daftar, halaman, dan grafiknya terisi seperti perusahaan yang sudah berjalan.
     * Trigger dimatikan sebentar karena ribuan dokumen ini langsung ditulis dalam status akhirnya.
     */
    private function history(DocumentType $doc, array $set): void
    {
        $rows = $set['rows'];
        $total = ($set['counts']['Semua'] ?? 0) - count($rows);
        if ($total <= 0) {
            return;
        }
        $have = array_count_values(array_column($rows, 'status'));
        $open = [];
        foreach ($doc->tabs as $name => $rule) {
            if (isset(self::PATHS[$rule]) && $rule !== 'posted') {
                $open = [...$open, ...array_fill(0, max(0, ($set['counts'][$name] ?? 0) - ($have[$rule] ?? 0)), $rule)];
            }
        }
        $closed = in_array('approved', $doc->tabs, true) && ! in_array('posted', $doc->tabs, true) ? 'approved' : 'posted';
        // Yang masih berjalan ada di ujung, yang ditolak atau batal tersebar sepanjang tahun.
        $final = array_values(array_filter($open, fn ($s) => in_array($s, ['rejected', 'void'], true)));
        $open = array_values(array_diff($open, ['rejected', 'void']));
        $statuses = [...array_fill(0, max(0, $total - count($open)), $closed), ...array_slice($open, 0, $total)];
        foreach ($final as $i => $status) {
            $statuses[intdiv((2 * $i + 1) * ($total - count($open)), 2 * count($final))] = $status;
        }
        $recent = min(array_filter(array_map(self::number(...), $rows)) ?: [1]) - 1;
        // Nomor contoh bisa besar walau dokumennya sedikit. Yang dibuat bulan ini cukup seramai bulan lain, nomornya langsung mendekati contoh.
        $make = $this->todayCount($doc, $set) || $doc->type === 'pemeriksaan' ? $recent : min($recent, (int) ceil($total / 11.5));
        $dates = $this->dates($total, $make);
        for ($i = 1; $i <= min($recent, $this->todayCount($doc, $set) - count($rows)); $i++) {
            $dates[$total - $i] = Sample::today();
        }

        $made = $bodies = [];
        $sequence = [Sample::today()->format('Y/m') => $recent - $make];
        foreach ($statuses as $i => $status) {
            $same = array_values(array_filter($rows, fn ($r) => $r['status'] === $status && ! isset($r['stage']))) ?: $rows;
            $from = $same[$i % count($same)];
            $period = $dates[$i]->format('Y/m');
            $sequence[$period] = ($sequence[$period] ?? 0) + 1;
            $data = $this->vary($doc->type, $i, $status, $dates[$i]) + $this->near($from['data'], $dates[$i]);
            // Nilainya dibuat berbeda-beda, antara 60 dan 140 persen dari contohnya.
            [$body, $amount] = Sample::scale($doc, $data, $rows[0]['lines'] ?? [], isset($from['amount']) ? round($from['amount'] * (60 + $i * 37 % 81) / 100, -2) : null);
            $bodies[] = json_encode($body ?: [(object) []], JSON_UNESCAPED_UNICODE);
            $made[] = [
                'company_id' => $this->company, 'branch_id' => $this->branch, 'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'number' => sprintf('%s/MDN/%s/%05d', $doc->config['prefix'], $period, $sequence[$period]),
                'doc_date' => $dates[$i]->toDateString(), 'status' => $status, 'stage' => null, 'party' => $this->party($doc, $data), 'amount' => isset($from['amount']) ? $amount : null, 'data' => $data,
                'void_date' => $status === 'void' ? $dates[$i]->toDateString() : null, 'void_reason' => $status === 'void' ? 'Salah input' : null,
                'created_by' => $this->users[$i % 3 ? 'Sari Nasution' : 'Putri Harahap'], 'created_at' => $dates[$i]->setTime(9, $i % 60),
            ];
        }
        $this->match($doc, $set, $made);
        DB::statement('alter table records disable trigger user');
        DB::statement('alter table record_lines disable trigger user');
        foreach (array_chunk($made, 1000) as $n => $chunk) {
            DB::table('records')->insert(array_map(fn ($r) => ['data' => json_encode($r['data'], JSON_UNESCAPED_UNICODE)] + $r, $chunk));
            DB::insert('insert into record_lines (company_id, doc_id, data) select r.company_id, r.id, l.value from unnest(?::text[], ?::jsonb[]) b (number, body) join records r on r.number = b.number cross join jsonb_array_elements(b.body) l order by r.id',
                [self::list(array_column($chunk, 'number')), self::list(array_slice($bodies, $n * 1000, 1000))]);
        }
        DB::statement('alter table records enable trigger user');
        DB::statement('alter table records disable trigger post');
        DB::statement('alter table record_lines enable trigger user');
        foreach ($sequence as $period => $last) {
            DB::table('document_sequences')->insert(['company_id' => $this->company, 'branch_id' => $this->branch, 'doc_type' => $doc->config['prefix'], 'period' => $period, 'last_number' => $last]);
        }
    }

    /** Jumlah dokumen bertanggal hari ini, untuk jenis yang punya tab Hari ini. */
    private function todayCount(DocumentType $doc, array $set): int
    {
        return $set['counts'][array_search('today', $doc->tabs, true) ?: ''] ?? self::DAILY[$doc->type] ?? 0;
    }

    /** Isian yang di data contoh hanya punya satu atau dua macam nilai, dibuat beragam supaya grafiknya wajar. */
    private function vary(string $type, int $i, string $status, Carbon $date): array
    {
        $pick = function (array $weights) use ($i) {
            $at = $i * 37 % 100;
            foreach ($weights as $name => $weight) {
                if (($at -= $weight) < 0) {
                    return $name;
                }
            }

            return $name;
        };

        return match ($type) {
            'tiket' => ['saluran' => $pick(['WhatsApp' => 62, 'Telepon' => 21, 'Email' => 11, 'Portal' => 6])],
            'lamaran' => $status === 'submitted' ? ['kecocokan' => (62 + $i * 11 % 34).'%'] : [],
            'permintaan-karyawan' => ['mulai' => $date->copy()->addDays(14 + $i * 5 % 15)->toDateString()],
            default => [],
        };
    }

    /** Penjualan kasir di hari terakhir: tiap kasir, jam, dan barang terlarisnya sama dengan ringkasan di desain. */
    private function cashier(): void
    {
        $desks = [['Kasir 1', 'Putri Harahap', 64, 8420000], ['Kasir 2', 'Lestari Ginting', 51, 6980000], ['Kasir Belawan', 'Bona Sitorus', 27, 3240000]];
        $hours = ['09' => 12, '10' => 17, '11' => 19, '12' => 23, '13' => 16, '14' => 14, '15' => 15, '16' => 15, '17' => 11];
        $best = ['KOP-250' => 38, 'MNY-001' => 31, 'GUL-500' => 24, 'BRS-005' => 17];
        $products = DB::table('products')->orderBy('id')->get(['sku', 'name', 'price', 'is_active'])->keyBy('sku');
        $others = $products->filter(fn ($p) => $p->is_active && $p->price >= 45000 && $p->price <= 160000 && ! isset($best[$p->sku]))->values();
        $clock = array_merge(...array_map(fn ($h, $n) => array_fill(0, $n, $h), array_keys($hours), $hours));
        $docs = DB::table('records')->where(['type' => 'transaksi', 'status' => 'posted', 'doc_date' => Sample::today()->toDateString()])->orderBy('id')->get(['id', 'data', 'party']);
        DB::statement('alter table records disable trigger user');
        DB::statement('alter table record_lines disable trigger user');
        $n = 0;
        foreach ($desks as [$desk, $who, $count, $total]) {
            $left = $total;
            for ($i = 0; $i < $count && isset($docs[$n]); $i++, $n++) {
                $mean = $left / ($count - $i);
                $amount = $i === $count - 1 ? $left : round($mean * (60 + $n * 29 % 81) / 100, -2);
                $left -= $amount;
                $lines = [];
                $rest = $amount;
                foreach ($best as $sku => $qty) {
                    if ($qty > 0 && ($n + strlen($sku) + ord($sku)) % 2 === 0 && $rest > $products[$sku]->price * 1.5) {
                        $best[$sku]--;
                        $lines[] = ['barang' => $products[$sku]->name, 'sku' => $sku, 'jumlah' => 1, 'harga' => (float) $products[$sku]->price, 'total' => (float) $products[$sku]->price];
                        $rest -= $products[$sku]->price;
                    }
                }
                $p = $others[$n * 7 % $others->count()];
                $qty = max(1, round($rest / $p->price));
                $lines[] = ['barang' => $p->name, 'sku' => $p->sku, 'jumlah' => $qty, 'harga' => round($rest / $qty, 2), 'total' => $rest];
                $pay = $n * 41 % 100 < 36 ? 'Tunai' : ($n % 3 ? 'QRIS' : 'Kartu debit');
                DB::table('records')->where('id', $docs[$n]->id)->update(['amount' => $amount, 'data' => json_encode(['mesin' => $desk, 'kasir' => $who, 'bayar' => $pay, 'waktu' => Sample::today()->format('Y-m-d').'T'.$clock[$n * 53 % count($clock)].':'.sprintf('%02d', $n * 17 % 60)] + json_decode($docs[$n]->data, true), JSON_UNESCAPED_UNICODE)]);
                DB::table('record_lines')->where('doc_id', $docs[$n]->id)->delete();
                DB::table('record_lines')->insert(array_map(fn ($l) => ['doc_id' => $docs[$n]->id, 'data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $lines));
            }
        }
        DB::statement('alter table records enable trigger user');
        DB::statement('alter table record_lines enable trigger user');
        DB::statement('alter table records disable trigger post');
    }

    /** Menyesuaikan tanggal dan keterangan supaya isi tab seperti "Terlambat" atau "Hari ini" sebanyak di desain. */
    private function match(DocumentType $doc, array $set, array &$made): void
    {
        $today = Sample::today();
        $open = array_keys(array_filter($made, fn ($r) => in_array($r['status'], ['submitted', 'approved'], true)));
        foreach ($doc->tabs as $name => $rule) {
            [$kind, $key] = explode(':', $rule, 2) + [1 => ''];
            $want = $set['counts'][$name] ?? 0;
            if ($kind === 'late') {
                $have = count(array_filter($set['rows'], fn ($r) => $r['status'] === 'approved' && ($r['data'][$key] ?? '9') < '2026-12-28'));
                foreach ($open as $i => $n) {
                    $made[$n]['data'][$key] = ($i < $want - $have ? $today->copy()->subDays(2 + $i * 3) : $today->copy()->addDays(3 + $i * 2 % 25))->format(strlen($made[$n]['data'][$key] ?? '') > 10 ? 'Y-m-d\\T15:00' : 'Y-m-d');
                }
            } elseif ($kind === 'week') {
                foreach (array_keys($made) as $i => $n) {
                    $made[$n]['data'][$key] = $today->copy()->startOfWeek()->addDays($i < $want - 1 ? $i % 7 : 8 + $i * 3)->toDateString();
                }
            } elseif ($kind === 'stage') {
                $like = array_values(array_filter($set['rows'], fn ($r) => ($r['stage'] ?? '') === $key));
                $status = $like[0]['status'] ?? 'approved';
                $fit = array_slice(array_keys(array_filter($made, fn ($r) => $r['status'] === $status)), -max(0, $want - count($like)) ?: PHP_INT_MAX);
                foreach ($want > count($like) ? $fit : [] as $n) {
                    $made[$n]['stage'] = $key;
                }
            }
        }
    }

    private static function list(array $values): string
    {
        return '{'.implode(',', array_map(fn ($v) => '"'.addcslashes($v, '"\\').'"', $values)).'}';
    }

    /** Nomor urut di bulan contoh, atau 0 bila dokumennya dari bulan sebelumnya. */
    private static function number(array $row): int
    {
        return preg_match('#/2026/12/(\d+)$#', $row['number'], $m) ? (int) $m[1] : 0;
    }

    /** Tanggal dokumen lama: $recent dokumen di bulan ini, sisanya tersebar di sebelas bulan sebelumnya. */
    private function dates(int $total, int $recent): array
    {
        $recent = min(max(0, $recent), $total);
        $month = Sample::today()->startOfMonth();
        $old = $total - $recent;
        $start = $month->copy()->subMonths(11);
        $days = (int) $start->diffInDays($month);
        $out = [];
        for ($i = 0; $i < $old; $i++) {
            $out[] = $start->copy()->addDays(intdiv($i * $days, $old));
        }
        $passed = max(1, Sample::today()->day - 9);
        for ($i = 0; $i < $recent; $i++) {
            $out[] = $month->copy()->addDays(intdiv($i * $passed, $recent));
        }

        return $out;
    }

    /** Menggeser tanggal di dalam contoh supaya berdekatan dengan tanggal dokumennya. */
    private function near(array $data, Carbon $date): array
    {
        $days = Sample::days($date);
        foreach ($data as $key => $value) {
            if (is_string($value) && preg_match('/^\d{4}-\d\d-\d\d/', $value)) {
                $data[$key] = Carbon::parse($value)->addDays($days)->format(strlen($value) > 10 ? 'Y-m-d\TH:i' : 'Y-m-d');
            }
        }

        return $data;
    }

    private function party(DocumentType $doc, array $data): string
    {
        $key = $doc->config['party'];

        return isset($data[$key], $doc->known[$key]) ? $doc->known[$key]->show($data[$key]) : '-';
    }
}
