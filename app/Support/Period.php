<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Hari kerja terakhir di cabang ini. Ringkasan memakainya supaya awal bulan tidak tampil kosong. */
final class Period
{
    public static function today(): Carbon
    {
        return once(function () {
            $date = DB::table('records')->where('branch_id', session('branch_id'))->where('doc_date', '<=', today())->max('doc_date');

            return $date && today()->diffInDays($date, true) <= 45 ? Carbon::parse($date) : today();
        })->copy(); // Carbon bisa berubah, jadi yang disimpan once() tidak boleh ikut terpakai
    }

    /** @return array{0: string, 1: string} hari pertama dan terakhir bulan berjalan */
    public static function month(int $back = 0): array
    {
        $start = self::today()->startOfMonth()->subMonthsNoOverflow($back);

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }
}
