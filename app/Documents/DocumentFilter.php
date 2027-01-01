<?php

namespace App\Documents;

use App\Support\Period;
use Illuminate\Database\Query\Builder;

/**
 * Saringan tab di daftar dokumen. Aturannya ditulis di config 'tabs':
 * status (approved), stage:Selisih, today, week:isian, late:isian (tanggalnya sudah lewat), ontime:isian (disetujui dan belum lewat), atau sumber:Manual.
 */
final class DocumentFilter
{
    public static function apply(Builder $query, DocumentType $doc, string $rule): Builder
    {
        [$sql, $bindings] = self::where($doc, $rule);

        return $query->whereRaw($sql, $bindings);
    }

    /** @return array<string, int> tab => jumlah dokumen, 'Semua' lebih dulu */
    public static function counts(Builder $query, DocumentType $doc): array
    {
        $select = ['count(*) as c'];
        $bindings = [];
        foreach (array_values($doc->tabs) as $i => $rule) {
            [$sql, $values] = self::where($doc, $rule);
            $select[] = "count(*) filter (where $sql) as c$i";
            array_push($bindings, ...$values);
        }

        return array_combine(['Semua', ...array_keys($doc->tabs)], array_map(intval(...), (array) $query->selectRaw(implode(', ', $select), $bindings)->first()));
    }

    /** @return array{0: string, 1: array} */
    private static function where(DocumentType $doc, string $rule): array
    {
        [$name, $value] = explode(':', $rule, 2) + [1 => ''];

        return match ($name) {
            'today' => ['d.doc_date = ?', [Period::today()->toDateString()]],
            'week' => ["left(d.data->>'$value', 10) between ? and ?", [Period::today()->startOfWeek()->toDateString(), Period::today()->endOfWeek()->toDateString()]],
            'late' => ["({$doc->sqlStatus()} in ('submitted', 'approved') and left(d.data->>'$value', 10) < ?)", [Period::today()->toDateString()]],
            'ontime' => ["({$doc->sqlStatus()} = 'approved' and coalesce(left(d.data->>'$value', 10), '9') >= ?)", [Period::today()->toDateString()]],
            'stage' => ['d.stage = ?', [$value]],
            'sumber' => ["d.data->>'sumber' = ?", [$value]],
            default => ["{$doc->sqlStatus()} = ?", [$name]],
        };
    }
}
