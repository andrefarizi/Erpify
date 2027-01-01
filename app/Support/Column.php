<?php

namespace App\Support;

/**
 * Satu kolom tabel, dibaca dari pasangan 'Judul>' => '*@isian+keterangan' di config/modules.
 *
 * Tanda di judul: > rata kanan. Tanda di isian: = tidak bisa diketik, * tebal, @ dengan inisial nama,
 * # sebagai label status, + isian kedua di baris bawah.
 */
final readonly class Column
{
    private function __construct(
        public string $label,
        public bool $right,
        public bool $fixed,
        public bool $bold,
        public bool $avatar,
        public bool $stamp,
        public string $key,
        public ?string $sub,
        public ?Field $field,
        public int $width,
    ) {}

    /**
     * @param  array<string, string>  $specs
     * @param  list<int>  $widths  lebar dalam piksel, 0 berarti mengisi sisa ruang
     * @param  array<string, Field>  $fields
     * @return list<self>
     */
    public static function parseAll(array $specs, array $widths, array $fields): array
    {
        return array_map(function (string $label, string $spec, ?int $width) use ($fields) {
            preg_match('/^([=*@#]*)([a-z_0-9]+)(?:\+([a-z_0-9]+))?$/', $spec, $m);

            return new self(rtrim($label, '>'), str_ends_with($label, '>'), str_contains($m[1], '='), str_contains($m[1], '*'), str_contains($m[1], '@'), str_contains($m[1], '#'), $m[2], $m[3] ?? null, $fields[$m[2]] ?? null, $width ?? 0);
        }, array_keys($specs), $specs, array_pad($widths, count($specs), 0));
    }

    /** Isi sel: tulisan utama dan baris keduanya. */
    public function text(array $row): string
    {
        $value = $row[$this->key] ?? null;

        return match (true) {
            $this->field !== null => $this->field->show($value),
            $this->key === 'amount' => $value === null ? '-' : rupiah($value),
            $this->key === 'doc_date' => tanggal($value),
            default => (string) ($value ?? '-'),
        };
    }
}
