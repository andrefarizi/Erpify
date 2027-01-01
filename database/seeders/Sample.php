<?php

namespace Database\Seeders;

use App\Documents\DocumentType;
use Illuminate\Support\Carbon;

/**
 * Membaca data contoh di database/seeders/contoh, yang ditulis seolah hari ini tanggal 28 Desember 2026.
 * Tanggalnya digeser per bulan, jadi hari terakhir data contoh selalu tanggal 28 terdekat yang sudah lewat.
 */
final class Sample
{
    private const WRITTEN = '2026-12-28';

    public static function read(string $module): array
    {
        $path = __DIR__."/contoh/$module.json";

        return is_file($path) ? json_decode(file_get_contents($path), true) : [];
    }

    /** Hari terakhir yang punya data contoh. */
    public static function today(): Carbon
    {
        $now = today();

        return $now->day >= 28 ? $now->setDay(28) : $now->startOfMonth()->subMonth()->setDay(28);
    }

    /** Menggeser semua tanggal di dalam data. Tulisan seperti "28 Des, 08.00" tidak ikut berubah. */
    public static function shift(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::shift(...), $value);
        }
        if (! is_string($value) || ! preg_match('/^\d{4}-\d\d-\d\d(T\d\d:\d\d)?$/', $value, $m)) {
            return $value;
        }

        return Carbon::parse($value)->addMonthsNoOverflow(self::months())->format(isset($m[1]) ? 'Y-m-d\TH:i' : 'Y-m-d');
    }

    /** Hari dari tanggal contoh ke tanggal lain, untuk dokumen lama yang meniru isi contoh. */
    public static function days(Carbon $date): int
    {
        return (int) Carbon::parse(self::WRITTEN)->diffInDays($date);
    }

    /**
     * Menyesuaikan harga di baris supaya nilai dokumennya mendekati $amount, lalu menghitung ulang nilainya.
     *
     * @return array{0: list<array>, 1: float}
     */
    public static function scale(DocumentType $doc, array $data, array $lines, ?float $amount): array
    {
        $key = $doc->config['total'] ?? null;
        if ($amount === null || ! $key || ! $lines || ! ($now = $doc->amount($data, $lines))) {
            return [$lines, (float) $amount];
        }
        $price = isset($doc->formulas()[$key]) ? 'harga' : $key;
        foreach ($lines as &$line) {
            if (is_numeric($line[$price] ?? null)) {
                $line[$price] = round($line[$price] * $amount / $now, 2);
            }
            $line = $doc->calculate($line);
        }

        return [$lines, $amount];
    }

    private static function months(): int
    {
        $written = Carbon::parse(self::WRITTEN);
        $now = self::today();

        return ($now->year - $written->year) * 12 + $now->month - $written->month;
    }
}
