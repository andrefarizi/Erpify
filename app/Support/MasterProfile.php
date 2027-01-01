<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Isi halaman rincian satu data induk: kotak angka dan tabel terkait.
 * Yang bisa dihitung dari transaksi dihitung di sini. Sisanya dibaca dari kolom data.
 */
final readonly class MasterProfile
{
    public function __construct(private MasterType $master, private object $row, private array $values) {}

    /** Isi satu baris sebagai isian => nilai, siap dibaca Column dan Field. */
    public static function values(MasterType $master, object $row): array
    {
        $values = json_decode($row->data ?? '{}', true) + (array) $row;
        $active = $row->is_active ?? true;
        $stage = $values['stage'] ?? ($master->table === 'users' && ! $row->last_login_at ? 'Undangan terkirim' : 'Aktif');

        return ['status' => $active ? $stage : 'Nonaktif', 'state' => $active ? ($stage === 'Aktif' ? 'posted' : 'approved') : 'draft'] + self::computed($master, $row) + $values;
    }

    /** @return list<array{0: string, 1: string, 2: string}> judul, angka besar, keterangan */
    public function stats(): array
    {
        $saved = $this->values['angka'] ?? [];

        return array_map(fn ($title, $i) => [$title, $saved[$i][0] ?? '-', $saved[$i][1] ?? 'Belum ada data'], $this->master->config['stats'], array_keys($this->master->config['stats']));
    }

    /** @return list<list<list<string>>> baris => kolom => tulisan utama dan keterangannya */
    public function related(): array
    {
        return match ($this->master->type) {
            'peran' => DB::table('user_roles as ur')->join('users as u', 'u.id', 'ur.user_id')->leftJoin('branches as b', 'b.id', 'ur.branch_id')->where('ur.role_id', $this->row->id)->orderBy('u.id')->limit(5)
                ->get(['u.name', 'u.email', 'b.name as branch', 'u.last_login_at'])->map(fn ($u) => [[$u->name, $u->email], [$u->branch ?? 'Semua cabang'], [kapan($u->last_login_at)]])->all(),
            default => $this->values['terkait'] ?? [],
        };
    }

    private static function computed(MasterType $master, object $row): array
    {
        return match ($master->type) {
            'produk' => self::product($row),
            'pengguna' => ['ringkas' => $row->email, 'terakhir_masuk' => kapan($row->last_login_at)],
            'peran' => ['ringkas' => "$row->pengguna pengguna"],
            default => [],
        };
    }

    private static function product(object $row): array
    {
        $stock = DB::table('stock_balances as b')->join('warehouses as w', 'w.id', 'b.warehouse_id')->where(['w.branch_id' => session('branch_id'), 'b.product_id' => $row->id])
            ->selectRaw('coalesce(sum(b.qty), 0) as qty, coalesce(sum(b.value) / nullif(sum(b.qty), 0), 0) as cost, count(*) filter (where b.qty > 0) as places')->first();
        $unit = DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->where(['pu.product_id' => $row->id, 'pu.factor' => 1])->value('u.name');

        return ['stok' => angka($stock->qty).' '.lcfirst($unit ?? ''), 'satuan_dasar' => $unit, 'harga_pokok' => round($stock->cost), 'kurang' => $stock->qty < $row->min_stock, 'gudang' => $stock->places];
    }
}
