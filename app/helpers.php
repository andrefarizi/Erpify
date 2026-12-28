<?php

use Illuminate\Support\Carbon;

function rupiah(string|float|int|null $n): string
{
    return ($n < 0 ? '-' : '').'Rp'.number_format(abs((float) $n), 0, ',', '.');
}

/** Jumlah tanpa nol di belakang koma: 10, 2,5. */
function angka(string|float|int|null $n): string
{
    return rtrim(rtrim(number_format((float) $n, 4, ',', '.'), '0'), ',');
}

function tanggal(?string $date, string $format = 'j M Y'): string
{
    return $date ? Carbon::parse($date)->translatedFormat($format) : '-';
}

/** Nomor dan jenis dokumen asal untuk baris yang punya source_type dan source_id. */
function source_documents(array $rows): array
{
    $types = array_column(array_map(fn ($type, $doc) => [$doc['table'], $type], array_keys(config('documents')), config('documents')), 1, 0);
    $found = [];
    foreach (collect($rows)->whereNotNull('source_type')->groupBy('source_type') as $table => $group) {
        foreach (Illuminate\Support\Facades\DB::table($table)->whereIn('id', $group->pluck('source_id'))->pluck('number', 'id') as $id => $number) {
            $found["$table:$id"] = ['type' => $types[$table], 'id' => $id, 'number' => $number];
        }
    }

    return $found;
}
