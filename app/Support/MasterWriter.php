<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Menyimpan satu data induk. Dipakai formulir dan impor Excel, jadi aturannya sama. */
final class MasterWriter
{
    /** Kolom yang dimiliki tiap tabel sendiri. Isian lain disimpan di kolom data. */
    public const COLUMNS = [
        'products' => ['sku', 'name', 'price', 'min_stock'], 'partners' => ['code', 'name', 'npwp'], 'warehouses' => ['code', 'name'],
        'accounts' => ['code', 'name', 'type'], 'units' => ['code', 'name'], 'entries' => ['code', 'name'],
        'branches' => ['code', 'name'], 'roles' => ['name'], 'users' => ['name', 'email'],
    ];

    /** Awalan kode yang dibuat otomatis bila formulirnya tidak punya isian kode. */
    private const PREFIX = ['pemasok' => 'V', 'pelanggan' => 'C', 'gudang' => 'G', 'cabang' => 'CB'];

    public function __construct(private readonly Accounts $accounts) {}

    /** @return array{0: array, 1: array} aturan dan nama isian */
    public function rules(MasterType $master): array
    {
        return [array_map(fn (Field $f) => $f->rules(), $master->fields), array_map(fn (Field $f) => lcfirst($f->label), $master->fields)];
    }

    /** Mengubah tulisan seperti Rp29.500 menjadi angka sebelum diperiksa. */
    public function clean(MasterType $master, array $input): array
    {
        $out = [];
        foreach ($master->fields as $name => $field) {
            $out[$name] = $field->clean($input[$name] ?? null);
        }

        return $out;
    }

    /** @param array $input isian yang sudah lolos rules() */
    public function store(MasterType $master, array $input): int
    {
        $row = $this->row($master, $input, []);
        if ($master->type === 'pengguna') {
            return $this->accounts->invite($row, $input['peran'], $input['cabang']);
        }
        $id = DB::table($master->table)->insertGetId($row + $master->where() + $this->code($master, $row) + (isset($master->config['branch']) ? ['branch_id' => session('branch_id')] : []));
        if ($master->type === 'produk') {
            DB::table('product_units')->insert(['product_id' => $id, 'unit_id' => self::unit($input['satuan_dasar']), 'factor' => 1]);
        } elseif ($master->type === 'peran') {
            $this->accounts->copyRole($input['mulai_dari'] ?? null, $id);
        }

        return $id;
    }

    public function update(MasterType $master, int $id, array $input): void
    {
        $old = $master->table === 'units' ? [] : json_decode(DB::table($master->table)->where('id', $id)->value('data'), true);
        DB::table($master->table)->where('id', $id)->update($this->row($master, $input, $old));
        if ($master->type === 'pengguna') {
            $this->accounts->assign($id, $input['peran'], $input['cabang']);
        }
    }

    public static function unit(?string $name): int
    {
        return (int) DB::table('units')->where('name', $name)->value('id');
    }

    private function row(MasterType $master, array $input, array $old): array
    {
        $input = array_diff_key(array_filter($input, fn ($v) => $v !== null && $v !== ''), $master->config['computed'] ?? [], ['mulai_dari' => 1]);
        $columns = array_flip(self::COLUMNS[$master->table]);

        return array_intersect_key($input, $columns) + ($master->table === 'units' ? [] : ['data' => json_encode((object) (array_diff_key($input, $columns) + array_diff_key($old, $master->fields)), JSON_UNESCAPED_UNICODE)]);
    }

    private function code(MasterType $master, array $row): array
    {
        if (isset($row[$master->code])) {
            return [];
        }
        $prefix = $master->config['prefix'] ?? self::PREFIX[$master->type];
        $last = (int) DB::table($master->table)->where($master->isEntry ? $master->where() : [])->where('code', 'like', "$prefix-%")->max(DB::raw("substring(code from '[0-9]+$')::int"));

        return ['code' => sprintf('%s-%0'.($master->isEntry ? 3 : 4).'d', $prefix, $last + 1)];
    }
}
