<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Satu isian formulir, dibaca dari tulisan "Label|jenis|contoh;contoh" di config/modules.
 * Label yang diakhiri tanda tanya boleh dikosongkan.
 *
 * Jenis: text, area, date, datetime, number, money, checkbox, pilih:A/B/C, data:karyawan,
 * product, vendor, customer, warehouse, user (menyimpan nama), dan id:vendors (menyimpan id).
 */
final readonly class Field
{
    private const ID_TABLES = ['vendors' => 'partners', 'warehouses' => 'warehouses', 'all_warehouses' => 'warehouses', 'accounts' => 'accounts'];

    private function __construct(
        public string $label,
        public string $kind,
        public string $arg,
        public bool $required,
        public array $examples,
    ) {}

    public static function parse(string $spec): self
    {
        [$label, $kind, $examples] = explode('|', $spec, 3) + [1 => 'text', 2 => ''];
        [$kind, $arg] = explode(':', $kind, 2) + [1 => ''];

        return new self(rtrim($label, '?'), $kind, $arg, ! str_ends_with($label, '?'), $examples === '' ? [] : explode(';', $examples));
    }

    /** @return array<string, self> */
    public static function parseAll(array $specs): array
    {
        return array_map(self::parse(...), $specs);
    }

    public function isNumber(): bool
    {
        return in_array($this->kind, ['number', 'money'], true);
    }

    /** Pilihan untuk daftar turun, atau null bila isiannya diketik. */
    public function options(): ?array
    {
        $names = fn ($query) => $query->orderBy('name')->pluck('name', 'name')->all();

        // shortcut: semua pilihan dimuat ke halaman, ganti dengan pencarian saat satu daftar lebih dari sekitar 2.000
        return match ($this->kind) {
            'pilih' => $this->choices(),
            'data' => $names(DB::table('entries')->where(['type' => $this->arg, 'is_active' => true])),
            'product' => $names(DB::table('products')->where('is_active', true)),
            'vendor' => $names(DB::table('partners')->where('is_vendor', true)),
            'customer' => $names(DB::table('partners')->where('is_customer', true)),
            'warehouse' => $names(DB::table('warehouses')->where('branch_id', session('branch_id'))),
            'user' => $names(DB::table('users')->where('is_active', true)->whereIn('id', DB::table('user_roles')->select('user_id'))),
            'id' => match ($this->arg) {
                'vendors' => DB::table('partners')->where('is_vendor', true)->orderBy('name')->pluck('name', 'id')->all(),
                'warehouses' => DB::table('warehouses')->where('branch_id', session('branch_id'))->orderBy('name')->pluck('name', 'id')->all(),
                'all_warehouses' => DB::table('warehouses')->orderBy('name')->pluck('name', 'id')->all(),
                'accounts' => DB::table('accounts')->orderBy('code')->selectRaw("id, code || ' ' || name as name")->pluck('name', 'id')->all(),
            },
            default => null,
        };
    }

    /** @param array|null $options hasil options(), supaya tidak dibaca dua kali */
    public function rules(?array $options = null): array
    {
        return [$this->required ? 'required' : 'nullable', ...match ($this->kind) {
            'number', 'money' => ['numeric', 'min:0', 'max:99999999999'],
            'date' => ['date_format:Y-m-d'],
            'datetime' => ['date_format:Y-m-d\TH:i'],
            'checkbox' => ['boolean'],
            'area' => ['string', 'max:1000'],
            'text' => ['string', 'max:200'],
            'id' => ['bail', 'integer', 'exists:'.self::ID_TABLES[$this->arg].',id'],
            default => [Rule::in(array_keys($options ?? $this->options() ?? []))],
        }];
    }

    public function show(mixed $value): string
    {
        return match (true) {
            $this->kind === 'checkbox' => $value ? 'Aktif' : 'Nonaktif',
            $value === null || $value === '' => '-',
            $this->kind === 'money' => rupiah($value),
            $this->kind === 'number' => angka($value),
            $this->kind === 'date' => tanggal($value),
            $this->kind === 'datetime' => tanggal($value, 'j M Y, H.i'),
            $this->kind === 'pilih' => (string) ($this->choices()[$value] ?? $value),
            default => (string) $value,
        };
    }

    /** "A/B" menjadi [A => A, B => B], "a=Satu/b=Dua" menjadi [a => Satu, b => Dua]. */
    private function choices(): array
    {
        $out = [];
        foreach (explode('/', $this->arg) as $choice) {
            [$value, $text] = explode('=', $choice, 2) + [1 => $choice];
            $out[$value] = $text;
        }

        return $out;
    }
}
