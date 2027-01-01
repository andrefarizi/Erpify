<?php

namespace App\Support;

/** Jam masuk dan pulang tiap shift. */
final class Shift
{
    public const HOURS = ['Kantor' => ['08:30', '17:00'], 'Pagi' => ['07:00', '15:00'], 'Sore' => ['15:00', '23:00'], 'Malam' => ['23:00', '07:00'], 'Sopir' => ['08:00', '17:00']];

    /** Shift yang bergiliran di jadwal gudang. */
    public const ROTATING = ['Pagi', 'Sore', 'Malam'];

    /** Kata pertama isian shift di data karyawan, misalnya "Pagi, 07.00 sampai 15.00". */
    public static function of(?string $text): string
    {
        $name = strtok((string) $text, ',');

        return isset(self::HOURS[$name]) ? $name : 'Kantor';
    }

    /** Berapa menit terlambat. */
    public static function late(string $shift, ?string $in): int
    {
        return $in && isset(self::HOURS[$shift]) ? max(0, self::minutes($in) - self::minutes(self::HOURS[$shift][0])) : 0;
    }

    private static function minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }
}
