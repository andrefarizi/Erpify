<?php

namespace App\People;

use App\Support\Shift;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Kehadiran karyawan di semua cabang yang boleh diurus pengguna. */
final class Attendance
{
    /** @return Collection<int, object{id: int, employee_id: int, name: string, job: string, shift: string, check_in: ?string, check_out: ?string, place: ?string, late: int, status: string, leave_until: ?string, leave_days: ?int}> */
    public static function on(Carbon $day): Collection
    {
        $date = $day->toDateString();
        $leave = DB::table('records')->where(['type' => 'cuti', 'status' => 'approved'])->whereRaw("data->>'mulai' <= ? and data->>'sampai' >= ?", [$date, $date])->get(['party', 'data'])->keyBy('party')->map(fn ($r) => json_decode($r->data));

        return DB::table('attendances as a')->join('entries as e', 'e.id', 'a.employee_id')->where('a.work_date', $date)->where('a.shift', '<>', 'Libur')->whereIn('a.branch_id', self::branches())->orderBy('e.id')
            ->selectRaw("a.*, e.name, coalesce(e.data->>'jabatan', e.data->>'ket') as job")->get()->each(function ($r) use ($leave) {
                $off = $r->check_in ? null : ($leave[$r->name] ?? null);
                $r->late = Shift::late($r->shift, $r->check_in);
                $r->leave_until = $off->sampai ?? null;
                $r->leave_days = $off->lama ?? null;
                $r->status = match (true) {
                    $off !== null => $off->jenis === 'Cuti tahunan' ? 'Cuti' : $off->jenis, $r->check_in === null => 'Belum absen', $r->late > 0 => 'Terlambat', default => 'Hadir'
                };
            });
    }

    /** @return array<string, int> nama hari => jumlah yang hadir, untuk sekian hari kerja terakhir */
    public static function presentPerDay(Carbon $until, int $days): array
    {
        return DB::table('attendances')->whereIn('branch_id', self::branches())->where('work_date', '<=', $until->toDateString())->whereNotNull('check_in')->groupBy('work_date')->orderByDesc('work_date')->limit($days)
            ->selectRaw('work_date, count(*) as n')->get()->reverse()->mapWithKeys(fn ($r) => [tanggal($r->work_date, 'D') => $r->n])->all();
    }

    /** @return list<int> */
    public static function branches(): array
    {
        return array_keys(Auth::user()->branchesWith('sdm.view'));
    }
}
