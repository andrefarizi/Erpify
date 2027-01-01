<?php

namespace App\Support;

use App\Documents\DocumentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Satu isian formulir, dibaca dari tulisan "Label|jenis|contoh" di config/modules.
 * Label yang diakhiri tanda tanya boleh dikosongkan.
 *
 * Jenis: text, email, area, date, datetime, number, number:pcs, money, meter, pilih:A/B/C, data:karyawan,
 * doc:pesanan, product, vendor, customer, partner, warehouse, unit, akun, role, branch (menyimpan nama), dan id:vendors (menyimpan id).
 */
final readonly class Field
{
    private const ID_TABLES = ['vendors' => 'partners', 'warehouses' => 'warehouses', 'all_warehouses' => 'warehouses', 'accounts' => 'accounts'];

    private function __construct(
        public string $label,
        public string $kind,
        public string $arg,
        public bool $required,
        public string $example,
    ) {}

    public static function parse(string $spec): self
    {
        [$label, $kind, $example] = explode('|', $spec, 3) + [1 => 'text', 2 => ''];
        [$kind, $arg] = explode(':', $kind, 2) + [1 => ''];

        return new self(rtrim($label, '?'), $kind, $arg, ! str_ends_with($label, '?'), $example);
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

    public function isDate(): bool
    {
        return in_array($this->kind, ['date', 'datetime'], true);
    }

    /** Pilihan untuk daftar turun, atau null bila isiannya diketik. */
    public function options(): ?array
    {
        $names = fn ($query) => $query->orderBy('name')->pluck('name', 'name')->all();

        // shortcut: semua pilihan dimuat ke halaman, ganti dengan pencarian saat satu daftar lebih dari sekitar 2.000
        return match ($this->kind) {
            'pilih' => $this->choices(),
            'data' => $names(DB::table('entries')->where(['type' => $this->arg, 'is_active' => true])),
            'doc' => $this->numbers(Modules::documents()[$this->arg]),
            'product' => $names(DB::table('products')->where('is_active', true)),
            'vendor' => $names(DB::table('partners')->where(['is_vendor' => true, 'is_active' => true])),
            'customer' => $names(DB::table('partners')->where(['is_customer' => true, 'is_active' => true])),
            'partner' => $names(DB::table('partners')->where('is_active', true)),
            'warehouse' => $names(DB::table('warehouses')->where('branch_id', session('branch_id'))),
            'unit' => $names(DB::table('units')),
            'role' => ($this->arg ? [$this->arg => $this->arg] : []) + $names(DB::table('roles')->where('is_active', true)),
            'branch' => ['Semua cabang' => 'Semua cabang'] + $names(DB::table('branches')->where('is_active', true)),
            'akun' => DB::table('accounts')->orderBy('code')->selectRaw("code || ' ' || name as name")->pluck('name', 'name')->all(),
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
            'text', 'meter' => ['string', 'max:200'],
            'email' => ['email', 'max:150'],
            'id' => ['bail', 'integer', 'exists:'.self::ID_TABLES[$this->arg].',id'],
            default => [Rule::in(array_keys($options ?? $this->options() ?? []))],
        }];
    }

    /** Mengubah tulisan seperti "Rp29.500" atau "7,1 km/l" menjadi angka sebelum diperiksa. */
    public function clean(mixed $value): mixed
    {
        if (! $this->isNumber() || ! is_string($value) || ! preg_match('/^\s*(-?)\s*(?:Rp)?\s*(-?[\d.,]+)/i', $value, $m)) {
            return $value;
        }
        $number = $m[2];
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $number) || str_contains($number, ',')) {
            $number = str_replace(['.', ','], ['', '.'], $number);
        }

        return $m[1].$number;
    }

    /** Tulisan di layar. $long memakai nama bulan lengkap, untuk formulir dan rincian. */
    public function show(mixed $value, bool $long = false): string
    {
        return match (true) {
            $this->kind === 'checkbox' => $value ? 'Aktif' : 'Nonaktif',
            $value === null || $value === '' => '-',
            $this->kind === 'money' => rupiah($value),
            $this->kind === 'number' => angka($value).match ($this->arg) {
                '' => '', '%' => '%', default => " $this->arg"
            },
            $this->kind === 'date' => tanggal($value, $long ? 'j F Y' : 'j M Y'),
            $this->kind === 'datetime' => tanggal($value, $long ? 'j F Y, H.i' : 'j M, H.i'),
            $this->kind === 'pilih' => (string) ($this->choices()[$value] ?? $value),
            $this->kind === 'id' => (string) (once(fn () => $this->options())[$value] ?? $value),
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

    /** Nomor dokumen yang sudah disetujui, terbaru di atas. */
    private function numbers(DocumentType $doc): array
    {
        return DB::table($doc->table)->where('branch_id', session('branch_id'))->when($doc->isRecord, fn ($q) => $q->where('type', $doc->type))
            ->whereIn('status', ['approved', 'posted'])->orderByDesc('id')->limit(200)->pluck('number', 'number')->all();
    }
}
