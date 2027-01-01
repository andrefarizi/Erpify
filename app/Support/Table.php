<?php

namespace App\Support;

/** Tabel untuk halaman yang angkanya dihitung sendiri: dipakai tampilan dan unduhan Excel. */
final class Table
{
    /** @var list<array{cells: array, href: ?string, kind: string}> */
    public array $rows = [];

    /**
     * @param  array<string, int>  $columns  judul => lebar dalam piksel, 0 mengisi sisa ruang. Judul berakhiran > rata kanan.
     * @param  int  $height  tinggi baris: 53 untuk dua baris tulisan, 45 untuk laporan
     */
    public function __construct(public readonly array $columns, public readonly int $height = 53, public readonly ?string $title = null) {}

    /** @param list<string|float|int|Cell|null> $cells  @param ''|'sub'|'total' $kind */
    public function row(array $cells, ?string $href = null, string $kind = ''): self
    {
        $this->rows[] = compact('cells', 'href', 'kind');

        return $this;
    }

    public function total(array $cells): self
    {
        return $this->row($cells, kind: 'total');
    }

    /** Tulisan di layar: angka memakai titik ribuan, nol menjadi garis. */
    public static function show(string|float|int|null $value): string
    {
        return is_string($value) || $value === null ? (string) $value : (round($value) == 0 ? '-' : ($value < 0 ? '-' : '').number_format(abs($value), 0, ',', '.'));
    }

    /** @return list<list<string|float|null>> baris judul dan isinya untuk Excel */
    public function export(): array
    {
        return [
            array_map(fn ($c) => rtrim($c, '>'), array_keys($this->columns)),
            ...array_map(fn ($r) => array_map(fn ($c) => $c instanceof Cell ? $c->value : $c, $r['cells']), $this->rows),
        ];
    }
}
