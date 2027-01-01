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
    /** nama => [peran, cabang, hari sejak terakhir masuk dan jamnya]. Cabang kosong berarti semua cabang. */
    private const PEOPLE = [
        'Rina Siregar' => ['Admin pembelian', 'MDN', '0 08:21'], 'Dimas Prakoso' => ['Manajer pembelian', null, '0 08:27'], 'Maria Simbolon' => ['Kepala gudang', 'MDN', '0 06:50'],
        'Sari Nasution' => ['Staf keuangan', 'MDN', '0 08:05'], 'Yusuf Lubis' => ['Staf gudang', 'MDN', '1 07:02'], 'Hendra Lim' => ['Direktur', null, '2 16:40'],
        'Tigor Saragih' => ['Kepala cabang', 'PMS', null], 'Lestari Ginting' => ['Sales', 'MDN', '0 08:24'], 'Tio Manurung' => ['Admin pembelian', 'MDN', '4 09:10'],
        'Nur Aisyah' => ['Admin pembelian', 'PMS', '0 08:40'], 'Putri Harahap' => ['Kasir', 'MDN', '0 06:58'], 'Joko Santoso' => ['Staf gudang', 'MDN', '0 07:12'],
        'Andi Wijaya' => ['Sales', 'MDN', '0 08:31'], 'Rudi Tarigan' => ['Staf gudang', 'MDN', '0 07:05'], 'Bona Sitorus' => ['Staf gudang', 'MDN', '1 15:20'],
        'Ucok Marbun' => ['Staf gudang', 'MDN', '3 10:02'], 'Dewi Tarigan' => ['SDM', 'MDN', '0 08:15'], 'Bagus Hartanto' => ['Kepala gudang', 'MDN', '0 07:30'],
        'Rotua Hutapea' => ['SDM', null, '1 13:44'], 'Fitri Lubis' => ['Kasir', 'MDN', '0 07:01'], 'Agus Salim' => ['Sales', 'MDN', '2 11:25'], 'Mega Pardede' => ['Manajer penjualan', 'MDN', '0 09:02'],
        'Ivan Halim' => ['Manajer keuangan', 'MDN', '1 08:50'], 'Nadia Purba' => ['Staf keuangan', 'MDN', '5 14:10'], 'Reza Siahaan' => ['Staf keuangan', 'MDN', '0 08:12'], 'Togar Situmorang' => ['Staf gudang', 'PMS', '1 07:18'],
        'Wati Sembiring' => ['Sales', 'PMS', '0 08:45'], 'Hotman Silalahi' => ['Staf gudang', 'PMS', '2 07:22'], 'Yanti Girsang' => ['Kasir', 'PMS', '0 06:55'], 'Eko Prabowo' => ['Staf gudang', 'MDN', '0 07:09'],
        'Lina Damanik' => ['Sales', 'PMS', '4 10:30'], 'Parlin Naibaho' => ['Staf gudang', 'MDN', '6 07:40'], 'Citra Manik' => ['Sales', 'MDN', null], 'Budi Karo' => ['Sales', 'MDN', '90 09:00'],
    ];

    /** Alur persetujuan awal. Langkah kedua pesanan dan pembayaran hanya untuk nilai di atas Rp50 juta. */
    private const FLOWS = [
        'permintaan' => [['role' => 'Admin pembelian']],
        'pesanan' => [['role' => 'Manajer pembelian'], ['role' => 'Direktur', 'min' => 50000000, 'hours' => 48, 'escalate' => null]],
        'pembayaran' => [['role' => 'Manajer keuangan'], ['role' => 'Direktur', 'min' => 50000000, 'hours' => 48, 'escalate' => null]],
        'penyesuaian' => [['role' => 'Kepala gudang'], ['role' => 'Admin pembelian']],
        'penawaran' => [['role' => 'Manajer penjualan', 'min' => 10, 'by' => 'diskon']],
        'cuti' => [['role' => 'Atasan langsung']],
        'klaim' => [['role' => 'Atasan langsung'], ['role' => 'Staf keuangan']],
        'jurnal-umum' => [],
    ];

    public function run(): void
    {
        $company = DB::table('companies')->insertGetId(['code' => 'TRG', 'name' => 'PT Toba Rasa Grosir', 'npwp' => '02.345.678.9-122.000', 'data' => json_encode([
            'bidang_usaha' => 'Grosir sembako dan kopi', 'telepon' => '061 4551 200', 'email' => 'kantor@tobarasa.id', 'alamat' => 'Jl. Gatot Subroto 128, Medan', 'target_penjualan' => 2600000000,
        ])]);
        $password = Hash::make('rahasia123');
        foreach (self::PEOPLE as $name => [, , $seen]) {
            [$days, $time] = explode(' ', $seen ?? '0 00:00');
            $users[$name] = DB::table('users')->insertGetId([
                'name' => $name, 'email' => strtolower(strtok($name, ' ')).'@tobarasa.id', 'password' => $password, 'is_active' => $name !== 'Budi Karo',
                'last_login_at' => $seen ? today()->subDays((int) $days)->setTimeFromTimeString($time) : null, 'data' => json_encode(['karyawan' => $name, 'verifikasi_dua_langkah' => 'Aktif']),
            ]);
        }
        SetTenant::use($company, $users['Hendra Lim']);

        $branches = ['MDN' => ['Medan', 'Kantor pusat', 'Hendra Lim', 'Jl. Gatot Subroto 128, Medan'], 'PMS' => ['Pematangsiantar', 'Dibuka 2025', 'Tigor Saragih', 'Jl. Merdeka 45, Pematangsiantar']];
        foreach ($branches as $code => [$name, $note, $head, $address]) {
            $branch[$code] = DB::table('branches')->insertGetId(['code' => $code, 'name' => $name, 'data' => json_encode(['ket' => $note, 'kepala_cabang' => $head, 'alamat' => $address, 'telepon' => '061 4551 200'])]);
        }
        foreach ($this->roles() as $name => [$note, $approves, $sees, $makes, $limit, $codes]) {
            $role[$name] = DB::table('roles')->insertGetId(['name' => $name, 'data' => json_encode(array_filter(['ket' => $note, 'bisa_menyetujui' => $approves, 'bisa_melihat' => $sees, 'bisa_membuat' => $makes, 'batas_nilai' => $limit]))]);
            DB::table('role_permissions')->insert(array_map(fn ($c) => ['role_id' => $role[$name], 'permission_code' => $c], $codes));
        }
        foreach (self::FLOWS as $type => $steps) {
            DB::table('approval_flows')->insert(['doc_type' => $type, 'is_active' => $steps !== [], 'steps' => json_encode(array_map(fn ($s) => $s + ['min' => 0, 'by' => 'amount', 'hours' => 24, 'escalate' => 'Direktur', 'delegate' => true, 'not_self' => true], $steps))]);
        }
        foreach (self::PEOPLE as $name => [$in, $code]) {
            DB::table('user_roles')->insert(['user_id' => $users[$name], 'role_id' => $role[$in], 'branch_id' => $code ? $branch[$code] : null]);
        }
    }

    /** @return array<string, array{0: string, 1: ?string, 2: string, 3: string, 4: ?int, 5: list<string>}> */
    private function roles(): array
    {
        $can = fn (array $abilities, array $actions = ['view', 'create']) => array_merge(...array_map(fn ($m) => array_map(fn ($a) => "$m.$a", $actions), $abilities));
        // Semua dokumen di beberapa modul, ditambah halaman dan data milik modulnya.
        $in = fn (array $modules, array $actions = ['view', 'create']) => array_merge($can($modules, array_values(array_intersect($actions, ['view', 'create']))),
            ...array_map(fn ($m) => array_merge([], ...array_values(array_map(fn ($d) => array_map($d->ability(...), $actions), Modules::documents($m)))), $modules));
        $look = ['master_data.view', 'stock.view'];
        $full = ['view', 'create', 'approve', 'void'];
        $all = DB::table('permissions')->pluck('code')->all();
        $modules = array_keys(Modules::all());

        $roles = [
            'Direktur' => ['Semua cabang, semua hak', 'Semua', 'Semua modul', 'Semua dokumen', null, $all],
            'Manajer pembelian' => ['Menyetujui pembelian sampai Rp50 juta', 'Pembelian', 'Semua modul', 'Pembelian', 50000000, [...$look, 'master_data.manage', 'journals.view', ...$in($modules, ['view']), ...$in(['pembelian'], $full)]],
            'Admin pembelian' => ['Mengelola permintaan dan pesanan', 'Permintaan', 'Pembelian, Gudang, Data induk', 'Permintaan, pesanan', 10000000, [...$look, 'master_data.manage', ...$in(['pembelian']), ...$in(['gudang'], ['view']), ...$can(['purchase_requisitions'], $full), 'purchase_orders.approve', 'stock_adjustments.approve']],
            'Kepala gudang' => ['Menyetujui penyesuaian stok', 'Penyesuaian stok', 'Gudang, Pembelian', 'Dokumen gudang', null, [...$look, ...$in(['pembelian'], ['view']), 'purchase_requisitions.create', ...$can(['goods_receipts'], $full), ...$in(['gudang', 'produksi', 'kualitas', 'armada'], $full), ...$in(['pemeliharaan'])]],
            'Staf gudang' => ['Menerima dan mengirim barang', null, 'Gudang', 'Penerimaan, transfer, opname', null, [...$look, 'pembelian.view', 'purchase_orders.view', ...$can(['purchase_requisitions', 'goods_receipts']), 'goods_receipts.approve', ...$in(['gudang', 'produksi', 'kualitas', 'armada', 'pemeliharaan'])]],
            'Staf keuangan' => ['Mencatat tagihan dan pembayaran', null, 'Keuangan, Pembelian, Penjualan', 'Tagihan, pembayaran, jurnal', null, [...$look, 'journals.view', 'journals.create', ...$in(['keuangan']), ...$in(['penjualan', 'pembelian'], ['view']), ...$can(['purchase_requisitions', 'purchase_orders']), 'klaim.view', 'klaim.approve']],
            'Sales' => ['Penawaran dan pesanan', null, 'Penjualan, Stok', 'Penawaran, pesanan', null, [...$look, ...$in(['penjualan', 'pemasaran', 'layanan'])]],
            'SDM' => ['Karyawan dan gaji', 'Cuti dan klaim', 'SDM, Rekrutmen', 'Cuti, klaim, gaji', null, ['master_data.view', ...$in(['sdm', 'rekrutmen'], $full), ...$in(['kontrak'])]],
            'Kepala cabang' => ['Semua hak di satu cabang', 'Semua di cabangnya', 'Semua modul', 'Semua dokumen', 25000000, array_diff($all, ['users.manage', 'settings.manage', 'books.close'])],
            'Manajer keuangan' => ['Menyetujui pembayaran sampai Rp50 juta', 'Pembayaran', 'Semua modul', 'Dokumen keuangan', 50000000, [...$look, 'journals.view', 'journals.create', 'books.close', ...$in($modules, ['view']), ...$in(['keuangan'], $full)]],
            'Manajer penjualan' => ['Menyetujui diskon penawaran', 'Diskon penawaran', 'Semua modul', 'Dokumen penjualan', null, [...$look, ...$in($modules, ['view']), ...$in(['penjualan', 'pemasaran', 'layanan'], $full)]],
            'Kasir' => ['Melayani di kasir', null, 'Kasir, Stok', 'Transaksi kasir', null, ['stock.view', ...$in(['kasir'])]],
        ];

        // Gaji dan penilaian hanya terlihat oleh yang mengurusnya.
        $private = fn ($name, $codes) => in_array($name, ['Direktur', 'SDM', 'Kepala cabang', 'Manajer keuangan'], true) ? $codes : array_filter($codes, fn ($c) => ! preg_match('/^(gaji|penilaian)\./', $c));

        foreach ($roles as $name => $r) {
            $roles[$name][5] = array_values(array_unique($private($name, $r[5])));
        }

        return $roles;
    }
}
