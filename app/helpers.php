<?php

use App\Support\Modules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function rupiah(string|float|int|null $n): string
{
    return ($n < 0 ? '-' : '').'Rp'.number_format(abs((float) $n), 0, ',', '.');
}

/** Uang yang disingkat untuk kotak ringkasan: Rp50 juta, Rp1,28 M, Rp131 rb. $short memakai jt. */
function singkat(string|float|int|null $n, bool $short = false): string
{
    $n = (float) $n;
    [$value, $unit] = match (true) {
        abs($n) >= 1e9 => [round($n / 1e9, 2), 'M'],
        abs($n) >= 1e6 => [round($n / 1e6, abs($n) < 1e8 ? 1 : 0), $short ? 'jt' : 'juta'],
        abs($n) >= 1e3 => [round($n / 1e3), $short ? 'rb' : 'ribu'],
        default => [round($n), ''],
    };

    return ($value < 0 ? '-' : '').'Rp'.trim(angka(abs($value)).' '.$unit);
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

/** Waktu yang dekat ditulis seperti orang bicara: Hari ini, 08.21. */
function kapan(?string $time): string
{
    $at = $time ? Carbon::parse($time)->timezone(config('app.timezone')) : null;

    return match (true) {
        $at === null => '-',
        $at->isToday() => 'Hari ini, '.$at->format('H.i'),
        $at->isYesterday() => 'Kemarin, '.$at->format('H.i'),
        default => $at->translatedFormat('j M Y'),
    };
}

/** Nomor dan jenis dokumen asal untuk baris yang punya source_type dan source_id. */
function source_documents(array $rows): array
{
    $types = array_flip(array_map(fn ($doc) => $doc->table, array_filter(Modules::documents(), fn ($doc) => ! $doc->isRecord)));
    $found = [];
    foreach (collect($rows)->whereNotNull('source_id')->groupBy('source_type') as $table => $group) {
        foreach (DB::table($table)->whereIn('id', $group->pluck('source_id'))->get(['id', 'number', ...$table === 'records' ? ['type'] : []]) as $row) {
            $found["$table:$row->id"] = ['type' => $row->type ?? $types[$table], 'id' => $row->id, 'number' => $row->number];
        }
    }

    return $found;
}
