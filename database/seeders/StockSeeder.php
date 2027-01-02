<?php

namespace Database\Seeders;

use App\Documents\Approvals;
use App\Http\Middleware\SetTenant;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Setahun pembelian dan gudang: permintaan, pesanan, penerimaan, pengiriman, transfer, dan penyesuaian.
 * Semuanya lewat alur biasa, jadi stok, harga pokok, dan jurnalnya dihitung database.
 */
class StockSeeder extends Seeder
{
    /** Pemasok => barang yang biasa dibeli darinya. */
    private const SUPPLY = [
        'CV Kopi Sidikalang' => ['KOP-250', 'KOP-1000'], 'PT Gula Deli Makmur' => ['GUL-500'], 'UD Beras Tanjung' => ['BRS-005'], 'CV Kemasan Prima' => ['KMS-250', 'LBL-250'],
        'PT Minyak Sawit Asri' => ['MNY-001'], 'CV Teh Simalungun' => ['TEH-100'], 'UD Garam Belawan' => ['GRM-500'], 'PT Plastik Andalas' => ['LBL-250'],
    ];

    private int $company;

    private int $branch;

    private array $users;

    private array $vendors;

    private array $warehouses;

    private array $units;

    /** @var array<string, object{id: int, sku: string, price: string}> */
    private array $products;

    /** @var array<int, array<string, int>> product_id => satuan => isi */
    private array $factors = [];

    /** @var array<int, array<int, float>> stok akhir tiap gudang seperti di data contoh: gudang => produk => jumlah */
    private array $target = [];

    public function run(): void
    {
        $this->company = DB::table('companies')->value('id');
        $this->branch = DB::table('branches')->where('code', 'MDN')->value('id');
        $this->users = DB::table('users')->pluck('id', 'name')->all();
        $this->vendors = DB::table('partners')->where('is_vendor', true)->pluck('id', 'name')->all();
        $this->warehouses = DB::table('warehouses')->pluck('id', 'name')->all();
        $this->units = DB::table('units')->pluck('id', 'name')->all();
        $this->products = DB::table('products')->get(['id', 'sku', 'price'])->keyBy('sku')->all();
        $names = array_flip($this->units);
        foreach (DB::table('product_units')->get() as $u) {
            $this->factors[$u->product_id][$names[$u->unit_id]] = (float) $u->factor;
        }
        foreach (DB::table('stock_balances')->get() as $b) {
            $this->target[$b->warehouse_id][$b->product_id] = (float) $b->qty;
        }

        $buying = Sample::read('pembelian')['documents'];
        $stock = Sample::read('gudang')['documents'];
        $deliveries = DB::table('records')->where('type', 'surat-jalan')->whereIn('status', ['approved', 'posted'])->orderBy('doc_date')->get(['id', 'number', 'doc_date'])->groupBy(fn ($d) => substr($d->doc_date, 0, 7));
        $first = Sample::today()->startOfMonth()->subMonths(11);
        for ($i = 0; $i < 12; $i++) {
            $month = $first->copy()->addMonths($i);
            $last = $i === 11;
            $this->buy($month, $last ? 37 : 17 + $i % 3, $last ? array_reverse($buying['pesanan']['rows']) : []);
            $this->transfers($month, $last ? 16 : 4, $last ? array_reverse($stock['transfer']['rows']) : []);
            $this->adjustments($month, $last ? 1 : 3, $last ? array_reverse($stock['penyesuaian']['rows']) : []);
            $this->sell($deliveries[$month->format('Y-m')] ?? collect(), $last);
        }
        $this->requests(array_reverse($buying['permintaan']['rows']));
        $this->others();
        $this->reservations();
        // Sembilan barang di bawah minimum, seperti di desain.
        DB::update('update products p set min_stock = greatest(1, floor(s.qty * 0.4)) from (select product_id, sum(qty) as qty from stock_balances group by 1) s where s.product_id = p.id and p.id > 30');
        DB::update('update products p set min_stock = floor(s.qty) + 1 from (select product_id, sum(qty) as qty from stock_balances where qty > 60 and product_id > 30 group by 1 having count(*) filter (where qty > 0) = 1 order by 1 limit 6) s where s.product_id = p.id');
        SetTenant::use($this->company, $this->users['Hendra Lim']);
    }

    /** Belanja tiap bulan dalam juta rupiah, termasuk PPN. */
    private const BOUGHT = [1265, 1210, 1540, 1390, 1352, 1446, 1418, 1515, 1379, 1689, 1583, 1738];

    /** @param list<array> $samples pesanan dari data contoh, dibuat sesudah $count pesanan biasa */
    private function buy(Carbon $month, int $count, array $samples): void
    {
        $days = $samples ? 17 : $month->daysInMonth - 4;
        $vendors = array_keys(self::SUPPLY);
        $usual = fn (int $i) => array_map(fn ($sku, $n) => $this->line($sku, 4 + ($i * 3 + $n) % 9), self::SUPPLY[$vendors[$i % count($vendors)]], array_keys(self::SUPPLY[$vendors[$i % count($vendors)]]));
        $sum = array_sum(array_map(fn ($i) => array_sum(array_map(fn ($l) => $l['qty'] * $l['unit_price'] * 1.11, $usual($i))), range(0, $count - 1)));
        $target = self::BOUGHT[11 - (int) round($month->diffInMonths(Sample::today()->startOfMonth()))] * 1e6 - array_sum(array_map(fn ($r) => in_array($r['status'], ['draft', 'rejected', 'void'], true) ? 0 : $r['amount'], $samples));
        for ($i = 0; $i < $count; $i++) {
            $vendor = $vendors[$i % count($vendors)];
            $date = $month->copy()->addDays(intdiv($i * $days, $count));
            $lines = array_map(fn ($l) => ['qty' => max(1, (int) round($l['qty'] * $target / $sum))] + $l, $usual($i));
            // Sebelas pesanan bulan terakhir masih menunggu, disetujui, atau batal. Sisanya sudah datang.
            $status = match (true) {
                $samples === [] => $i === 3 ? 'void' : 'received',
                $i < 11 => 'submitted',
                $i < 23 => 'approved',
                default => 'received',
            };
            // Kira-kira satu dari dua belas kiriman telat. Yang belum datang dijanjikan tiba di hari-hari berikutnya.
            $eta = $status === 'received' || ! $samples ? $date->copy()->addDays($i % 12 === 5 ? 3 : 7) : Sample::today()->addDays($i === 22 ? -1 : 1 + $i % 7);
            $this->order($vendor, $date, $lines, $status, $samples ? ($i < 30 ? 'PR' : null) : ($i % 4 ? null : 'PR'), ['perkiraan_tiba' => $eta->toDateString()]);
        }
        foreach ($samples as $row) {
            $vendor = $row['data']['vendor_id'];
            $usual = $this->line(self::SUPPLY[$vendor][0], 1)['unit_price'];
            $qty = max(1, $row['data']['diterima'] === 'Lengkap' ? (int) round($row['amount'] / 1.11 / $usual) : (int) preg_replace('/^\d+ dari /', '', $row['data']['diterima']));
            $lines = array_map(fn ($l) => $this->line($l['sku'], $l['jumlah'], $l['harga'], $l['satuan']), $row['lines'] ?? [])
                ?: [$this->line(self::SUPPLY[$vendor][0], $qty, round($row['amount'] / 1.11 / $qty, 2))];
            $status = ['posted' => 'received'][$row['status']] ?? $row['status'];
            $data = Sample::shift(array_diff_key($row['data'], array_flip(['vendor_id', 'tanggal_pesanan', 'diterima'])));
            $this->order($vendor, Carbon::parse(Sample::shift($row['data']['tanggal_pesanan'])), $lines, $status, null, $data, 'Sari Nasution', $row['number'] === 'PO/MDN/2026/12/00042' ? 18 : null);
        }
    }

    private function line(string $sku, int $qty, ?float $price = null, ?string $unit = null): array
    {
        $p = $this->products[$sku];
        $unit ??= array_key_last($this->factors[$p->id]);
        $cost = round((float) $p->price * 0.78 * $this->factors[$p->id][$unit], -2);

        return ['product_id' => $p->id, 'unit_id' => $this->units[$unit], 'qty' => $qty, 'unit_price' => $price ?? $cost];
    }

    private function order(string $vendor, Carbon $date, array $lines, string $status, ?string $from, array $data = [], string $author = 'Rina Siregar', ?int $partial = null): void
    {
        $data += ['dikirim_ke' => 'Gudang utama', 'pembayaran' => 'Tempo 30 hari', 'perkiraan_tiba' => $date->copy()->addDays(7)->toDateString()];
        $request = null;
        if ($from) {
            $request = $this->document('purchase_requisitions', 'Yusuf Lubis', $date->copy()->subDay()->max($date->copy()->startOfMonth()), ['note' => 'Stok di bawah minimum', 'data' => ['untuk_gudang' => 'Gudang utama', 'dibutuhkan' => $data['perkiraan_tiba']]],
                array_map(fn ($l) => array_diff_key($l, ['unit_price' => 1]) + ['data' => json_encode(['perkiraan_harga' => $l['qty'] * $l['unit_price']])], $lines), ['submitted', 'approved']);
            $data['dari_permintaan'] = $request->number;
            $ids = DB::table('purchase_requisition_lines')->where('doc_id', $request->id)->orderBy('id')->pluck('id');
            $lines = array_map(fn ($l, $i) => $l + ['requisition_line_id' => $ids[$i]], $lines, array_keys($lines));
        }
        $steps = ['draft' => ['submitted', 'draft'], 'submitted' => ['submitted'], 'approved' => ['submitted', 'approved'], 'received' => ['submitted', 'approved'], 'void' => ['submitted', 'approved', 'void']][$status];
        $order = $this->document('purchase_orders', $author, $date, ['vendor_id' => $this->vendors[$vendor], 'data' => $data], $lines, $steps);
        if ($status === 'received' || $partial) {
            $arrived = $date->copy()->addDays($partial ? 2 : 4)->min(Sample::today());
            $belawan = $order->id % 4 === 0;
            $this->document('goods_receipts', 'Yusuf Lubis', $arrived, ['po_id' => $order->id, 'warehouse_id' => $this->warehouses[$belawan ? 'Gudang Belawan' : 'Gudang utama'], 'note' => 'SJ-'.strtoupper(substr(md5($vendor), 0, 2)).'-'.(2000 + $order->id)],
                DB::table('purchase_order_lines')->where('doc_id', $order->id)->orderBy('id')->get()->map(fn ($l) => ['po_line_id' => $l->id, 'qty' => $partial ?? $l->qty])->all(), ['posted']);
        }
    }

    /** Barang keluar ke pelanggan sampai stok tinggal sedikit di atas target. Bulan terakhir tepat di target. */
    private function sell($deliveries, bool $last): void
    {
        if ($deliveries->isEmpty()) {
            return;
        }
        $n = 0;
        foreach (DB::table('stock_balances')->where('qty', '>', 0)->orderBy('warehouse_id')->orderBy('product_id')->get() as $b) {
            $keep = $this->target[$b->warehouse_id][$b->product_id] ?? 0;
            $out = $b->qty - ($last ? $keep : ceil($keep * 1.3));
            foreach ($out >= 3 && ! $last ? [floor($out / 3), floor($out / 3), $out - 2 * floor($out / 3)] : [$out] as $qty) {
                if ($qty > 0) {
                    $doc = $deliveries[$n++ % $deliveries->count()];
                    DB::table('stock_movements')->insert(['company_id' => $this->company, 'warehouse_id' => $b->warehouse_id, 'product_id' => $b->product_id, 'qty' => -$qty, 'value' => 0, 'moved_on' => $doc->doc_date, 'source_type' => 'records', 'source_id' => $doc->id]);
                }
            }
        }
    }

    private function transfers(Carbon $month, int $count, array $samples): void
    {
        for ($i = 0; $i < $count; $i++) {
            $sku = ['KOP-250', 'BRS-005', 'GRM-500', 'TEH-100'][intdiv($i, 2) % 4];
            $this->transfer($i % 2 ? 'Gudang Belawan' : 'Gudang utama', $month->copy()->addDays($i), 'Maria Simbolon', [['product_id' => $this->products[$sku]->id, 'qty' => 6]], ['submitted', 'approved', 'posted']);
        }
        foreach ($samples as $row) {
            $lines = array_map(fn ($l) => ['product_id' => $this->products[$l['sku']]->id, 'qty' => $l['jumlah'], 'data' => json_encode(array_intersect_key($l, ['dari_rak' => 1, 'ke_rak' => 1]))], $row['lines'] ?? [])
                ?: array_map(fn ($sku) => ['product_id' => $this->products[$sku]->id, 'qty' => 2], array_slice(['BRS-005', 'GRM-500', 'KOP-250', 'KOP-1000', 'CKL-200', 'BMB-050', 'TEH-020', 'BJI-001'], 0, (int) $row['data']['barang']));
            $steps = ['draft' => ['submitted', 'draft'], 'approved' => ['submitted', 'approved'], 'posted' => ['submitted', 'approved', 'posted'], 'void' => ['submitted', 'approved', 'posted', 'void']][$row['status']];
            $this->transfer($row['data']['dari'], Carbon::parse(Sample::shift($row['data']['tanggal_kirim'])), $row['data']['dibuat_oleh'], $lines, $steps, Sample::shift(array_intersect_key($row['data'], ['dikirim' => 1, 'sopir' => 1])));
        }
    }

    private function transfer(string $from, Carbon $date, string $author, array $lines, array $steps, array $data = []): void
    {
        $to = $from === 'Gudang utama' ? 'Gudang Belawan' : 'Gudang utama';
        $this->document('stock_transfers', $author, $date, ['warehouse_id' => $this->warehouses[$from], 'to_warehouse_id' => $this->warehouses[$to], 'data' => $data + ['sopir' => 'Joko Santoso', 'dikirim' => $date->format('Y-m-d').'T08:30']], $lines, $steps);
    }

    private function adjustments(Carbon $month, int $count, array $samples): void
    {
        $account = DB::table('accounts')->where('code', '5351')->value('id');
        for ($i = 0; $i < $count; $i++) {
            $this->document('stock_adjustments', 'Maria Simbolon', $month->copy()->addDays($i * 3), ['warehouse_id' => $this->warehouses['Gudang utama'], 'account_id' => $account, 'reason' => $i % 2 ? 'Selisih opname' : 'Barang rusak', 'data' => []],
                [['product_id' => $this->products['GRM-500']->id, 'qty' => -1]], ['submitted', 'approved', 'posted']);
        }
        foreach ($samples as $row) {
            $product = $this->products['BRS-005'];
            $lines = array_map(fn ($l) => ['product_id' => $this->products[$l['sku']]->id, 'qty' => $l['perubahan'], 'value' => $l['perubahan'] > 0 ? $l['nilai'] : null, 'data' => json_encode(['sebelum' => $l['sebelum'], 'sesudah' => $l['sesudah']])], $row['lines'] ?? [])
                ?: [['product_id' => $product->id, 'qty' => $row['amount'] < 0 ? -max(1, round(-$row['amount'] / 68000)) : max(1, round($row['amount'] / 68000)), 'value' => $row['amount'] > 0 ? $row['amount'] : null]];
            $opening = $row['data']['reason'] === 'Saldo awal';
            $steps = ['submitted' => ['submitted'], 'rejected' => ['submitted', 'rejected'], 'posted' => ['submitted', 'approved', 'posted']][$row['status']];
            $this->document('stock_adjustments', 'Maria Simbolon', Carbon::parse(Sample::shift($row['date'])), ['warehouse_id' => $this->warehouses[$row['data']['warehouse_id']], 'account_id' => $opening ? DB::table('accounts')->where('code', '3200')->value('id') : $account, 'reason' => $row['data']['reason'], 'data' => array_intersect_key($row['data'], ['dari_opname' => 1])], $lines, $steps);
        }
    }

    /** Saldo awal barang lain, diatur supaya nilai tiap gudang sama dengan data contoh. */
    private function others(): void
    {
        $products = DB::table('products')->whereNotIn('id', fn ($q) => $q->from('stock_balances')->select('product_id'))->orderBy('id')->get(['id', 'price']);
        $account = DB::table('accounts')->where('code', '3200')->value('id');
        $plan = []; // gudang => produk => jumlah dan nilai akhirnya
        foreach (['Gudang utama' => 3118400000, 'Gudang Belawan' => 781300000, 'Karantina' => 6500000] as $name => $target) {
            $left = $target - DB::table('stock_balances')->where('warehouse_id', $this->warehouses[$name])->sum('value');
            $chosen = $name === 'Gudang utama' ? $products : $products->nth($name === 'Karantina' ? 80 : 3);
            $total = $left;
            $weight = $chosen->sum(fn ($p) => 6 + $p->id * 7 % 9);
            foreach ($chosen as $i => $p) {
                $cost = round($p->price * 0.82);
                $last = $i === $chosen->count() - 1;
                $qty = max(1, round(($last ? $left : $total * (6 + $p->id * 7 % 9) / $weight) / $cost));
                $value = $last ? round($left, 2) : $qty * $cost; // barang terakhir menampung sisa pembulatan
                $plan[$name][$p->id] = [$qty, $value];
                $left -= $value;
            }
        }
        $moves = $this->shelving($plan);
        foreach ($plan as $name => $lines) {
            $this->document('stock_adjustments', 'Maria Simbolon', Sample::today()->startOfMonth()->subMonths(11), ['warehouse_id' => $this->warehouses[$name], 'account_id' => $account, 'reason' => 'Saldo awal', 'data' => []],
                array_map(fn ($id, $l) => ['product_id' => $id, 'qty' => $l[0], 'value' => $l[1]], array_keys($lines), $lines), ['submitted', 'approved', 'posted']);
        }
        foreach (array_chunk($moves, 45) as $i => $lines) {
            $this->transfer('Gudang Belawan', Sample::today()->startOfMonth()->subMonths(2)->addDays($i * 4), 'Maria Simbolon', $lines, ['submitted', 'approved', 'posted']);
        }
    }

    /**
     * Tujuh belas barang tidak pernah bergerak. Sisanya awalnya punya satu lebih di Belawan, lalu dipindah ke Gudang utama
     * di bulan Oktober dan November. Nilai akhir tiap gudang tidak berubah karena harga pokoknya sama.
     *
     * @return list<array{product_id: int, qty: int}>
     */
    private function shelving(array &$plan): array
    {
        $main = array_map(fn ($l) => $l[1], array_slice($plan['Gudang utama'], 0, -1, true));
        foreach ($plan['Gudang Belawan'] + $plan['Karantina'] as $id => $l) {
            unset($main[$id]);
        }
        asort($main);
        // Barang terakhir tiap gudang menampung sisa pembulatan, jadi harga pokoknya beda sendiri dan tidak dipindah. Yang cuma satu juga diam.
        $last = array_unique([array_key_last($plan['Gudang utama']), array_key_last($plan['Gudang Belawan']), ...array_keys(array_filter($plan['Gudang utama'], fn ($l) => $l[0] < 2))]);
        $main = array_diff_key($main, array_flip($last));
        $count = 17 - count($last);
        $left = 84100000 - array_sum(array_map(fn ($id) => ($plan['Gudang utama'][$id][1] ?? 0) + ($plan['Gudang Belawan'][$id][1] ?? 0), $last));
        $start = collect(range(0, count($main) - $count))->sortBy(fn (int $i) => abs(array_sum(array_slice($main, $i, $count)) - $left))->first();
        $idle = [...$last, ...array_slice(array_keys($main), $start, $count)];
        $moves = [];
        foreach ($plan['Gudang utama'] as $id => [$qty, $value]) {
            if (in_array($id, $idle, true)) {
                continue;
            }
            $cost = $value / $qty;
            $plan['Gudang utama'][$id] = [$qty - 1, $value - $cost];
            [$q, $v] = $plan['Gudang Belawan'][$id] ?? [0, 0];
            $plan['Gudang Belawan'][$id] = [$q + 1, $v + $cost];
            $moves[] = ['product_id' => $id, 'qty' => 1];
        }

        return $moves;
    }

    /** Pesanan yang belum dikirim memesan barang sebanyak yang tampil di halaman stok. Sisa nilainya dari barang lain yang stoknya banyak. */
    private function reservations(): void
    {
        $plan = [['KOP-250' => [24, 'Pcs']], ['BRS-005' => [20, 'Sak'], 'KOP-1000' => [6, 'Pcs']], ['MNY-001' => [10, 'Botol'], 'GRM-500' => [40, 'Pcs']], ['CKL-200' => [12, 'Pcs']]];
        $orders = DB::table('records as d')->where(['d.type' => 'pesanan-penjualan', 'd.status' => 'approved'])->whereNotExists(fn ($q) => $q->from('records as s')->where('s.type', 'surat-jalan')->whereIn('s.status', ['approved', 'posted'])->whereRaw("s.data->>'pesanan' = d.number"))
            ->orderBy('d.id')->get(['d.id', 'd.amount']);
        $others = DB::table('products as p')->join('stock_balances as s', 's.product_id', 'p.id')->where(['s.warehouse_id' => $this->warehouses['Gudang utama'], 'p.is_active' => true])->where('p.id', '>', 30)->orderByDesc('s.value')->orderBy('p.id')->limit(5 * $orders->count())->get(['p.sku', 'p.name', 'p.price', 'p.data']);
        $names = DB::table('products')->pluck('name', 'sku');
        DB::statement('alter table record_lines disable trigger user');
        foreach ($orders as $i => $order) {
            $line = fn (string $sku, string $name, float $qty, string $unit, float $price) => ['sku' => $sku, 'barang' => $name, 'jumlah' => $qty, 'satuan' => $unit, 'harga' => $price, 'total' => round($qty * $price, 2)];
            $lines = array_map(fn ($sku, $l) => $line($sku, $names[$sku], $l[0], $l[1], (float) $this->products[$sku]->price), array_keys($plan[$i] ?? []), $plan[$i] ?? []);
            $left = $order->amount / 1.11 - array_sum(array_column($lines, 'total'));
            foreach ($others->slice($i * 5, 5) as $other) {
                $qty = max(1, round($left / 5 / $other->price));
                $lines[] = ['total' => round($left / 5, 2)] + $line($other->sku, $other->name, $qty, json_decode($other->data)->satuan_dasar ?? 'Pcs', round($left / 5 / $qty, 2));
            }
            DB::table('record_lines')->where('doc_id', $order->id)->delete();
            DB::table('record_lines')->insert(array_map(fn ($l) => ['company_id' => $this->company, 'doc_id' => $order->id, 'data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $lines));
        }
        DB::statement('alter table record_lines enable trigger user');
    }

    /** Permintaan terbaru dari data contoh, yang belum menjadi pesanan. */
    private function requests(array $samples): void
    {
        foreach ($samples as $i => $row) {
            $lines = array_map(fn ($l) => ['product_id' => $this->products[$l['sku']]->id, 'unit_id' => $this->units[$l['satuan']], 'qty' => $l['jumlah'], 'data' => json_encode(['perkiraan_harga' => $l['perkiraan_harga'], 'sisa_stok' => $l['sisa_stok']])], $row['lines'] ?? []);
            if (! $lines) {
                $skus = array_slice(['KOP-250', 'GUL-500', 'BRS-005', 'MNY-001', 'TEH-100', 'GRM-500', 'CKL-200', 'KOP-1000'], 0, (int) $row['data']['barang']);
                $share = floor($row['amount'] / count($skus));
                $lines = array_map(fn ($sku, $n) => array_diff_key($this->line($sku, 4 + $n), ['unit_price' => 1]) + ['data' => json_encode(['perkiraan_harga' => $n ? $share : $row['amount'] - $share * (count($skus) - 1)])], $skus, array_keys($skus));
            }
            $steps = ['draft' => ['submitted', 'draft'], 'submitted' => ['submitted'], 'rejected' => ['submitted', 'rejected']][$row['status']] ?? ['submitted', 'approved'];
            $request = $this->document('purchase_requisitions', $row['data']['diminta_oleh'], Sample::today()->subDays(intdiv(7 - $i, 2)), ['note' => $row['data']['note'] ?? 'Kebutuhan rutin', 'data' => Sample::shift(array_intersect_key($row['data'], ['untuk_gudang' => 1, 'dibutuhkan' => 1]))], $lines, $steps);
            // PR 36 menjadi PO 45, dan yang sudah dipesan menjadi pesanan contoh yang sudah datang.
            $order = ['36' => '45', '35' => '43', '34' => '41', '32' => '39'][substr($row['number'], -2)] ?? null;
            if ($order && $row['status'] === 'posted') {
                $to = DB::table('purchase_order_lines as l')->join('purchase_orders as o', 'o.id', 'l.doc_id')->where('o.number', 'like', "%/000$order")->where('o.doc_date', '>=', Sample::today()->startOfMonth())->pluck('l.id');
                // Pesanannya sudah terkunci, jadi trigger dimatikan sebentar untuk menyambungkan data contoh.
                DB::statement('alter table purchase_order_lines disable trigger user');
                DB::statement('alter table purchase_requisition_lines disable trigger user');
                DB::table('purchase_requisition_lines')->where('doc_id', $request->id)->whereNot('id', $first = DB::table('purchase_requisition_lines')->where('doc_id', $request->id)->min('id'))->delete();
                DB::table('purchase_order_lines')->where('id', $to[0])->update(['requisition_line_id' => $first]);
                DB::statement('update purchase_requisition_lines l set (product_id, unit_id, qty, data) = (o.product_id, o.unit_id, o.qty, ?::jsonb) from purchase_order_lines o where o.id = ? and l.id = ?', [json_encode(['perkiraan_harga' => $row['amount']]), $to[0], $first]);
                DB::statement('alter table purchase_requisition_lines enable trigger user');
                DB::statement('alter table purchase_order_lines enable trigger user');
            }
        }
    }

    /** Membuat satu dokumen lalu menjalankannya sampai status terakhir di $steps. */
    private function document(string $table, string $author, Carbon $date, array $header, array $lines, array $steps): object
    {
        SetTenant::use($this->company, $this->users[$author]);
        $id = DB::table($table)->insertGetId(['branch_id' => $this->branch, 'doc_date' => $date->toDateString(), 'data' => json_encode((object) ($header['data'] ?? []), JSON_UNESCAPED_UNICODE)] + $header);
        $lineTable = substr($table, 0, -1).'_lines';
        DB::table($lineTable)->insert(array_map(fn ($l) => $l + ['doc_id' => $id], $lines));
        foreach ($steps as $status) {
            SetTenant::use($this->company, $this->users[in_array($status, ['approved', 'rejected'], true) ? ($author === 'Sari Nasution' ? 'Rina Siregar' : 'Dimas Prakoso') : $author]);
            DB::table($table)->where('id', $id)->update(['status' => $status] + ($status === 'void' ? ['void_date' => $date->toDateString(), 'void_reason' => 'Dibatalkan atas permintaan pemohon'] : []));
        }

        if (end($steps) === 'submitted') {
            app(Approvals::class)->start(Modules::documents()[['purchase_requisitions' => 'permintaan', 'purchase_orders' => 'pesanan', 'stock_adjustments' => 'penyesuaian', 'stock_transfers' => 'transfer'][$table]], $id);
        }

        return DB::table($table)->where('id', $id)->first(['id', 'number']);
    }
}
