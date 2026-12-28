<?php

use App\Support\Modules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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
    $types = array_flip(array_map(fn ($doc) => $doc->table, array_filter(Modules::documents(), fn ($doc) => ! $doc->isRecord)));
    $found = [];
    foreach (collect($rows)->whereNotNull('source_type')->groupBy('source_type') as $table => $group) {
        foreach (DB::table($table)->whereIn('id', $group->pluck('source_id'))->pluck('number', 'id') as $id => $number) {
            $found["$table:$id"] = ['type' => $types[$table], 'id' => $id, 'number' => $number];
        }
    }

    return $found;
}
