<?php

namespace Database\Seeders;

use App\Support\Shift;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Kehadiran tiga bulan terakhir, jadwal shift pekan ini, gaji setahun, dan penilaian triwulan berjalan. */
class PeopleSeeder extends Seeder
{
    /** Jam masuk hari terakhir: nama => [jam, lokasi]. Null berarti tidak absen. */
    private const TODAY = [
        'Rina Siregar' => ['08:21', 'Kantor Medan'], 'Dimas Prakoso' => ['08:27', 'Kantor Medan'], 'Maria Simbolon' => ['06:52', 'Gudang utama'], 'Yusuf Lubis' => ['07:16', 'Gudang utama'], 'Joko Santoso' => ['07:48', 'Gudang utama'],
        'Andi Wijaya' => ['08:30', 'Toko Amanah'], 'Putri Harahap' => null, 'Lestari Ginting' => ['08:25', 'Kantor Medan'], 'Ucok Marbun' => null, 'Reza Siahaan' => null, 'Nadia Purba' => ['08:42', 'Kantor Medan'],
    ];

    /** Jadwal gudang Senin sampai Minggu: P pagi, S sore, M malam, - libur. */
    private const ROSTER = ['Yusuf Lubis' => 'PPPS-P-', 'Maria Simbolon' => 'PPPP-P-', 'Ucok Marbun' => 'PSSM-S-', 'Bagus Hartanto' => 'SSMP--P', 'Dewi Tarigan' => 'SMPS--S', 'Rudi Hutapea' => 'MPS--PM'];

    /** Gaji yang sama persis dengan desain, dalam ribuan: pokok, tunjangan, lembur, potongan, pajak. */
    private const PAY = ['Rina Siregar' => [8500, 1500, 0, 340, 225], 'Dimas Prakoso' => [9000, 2000, 0, 360, 275], 'Maria Simbolon' => [7800, 1400, 0, 312, 161], 'Yusuf Lubis' => [4800, 900, 620, 192, 15.8], 'Joko Santoso' => [4500, 1100, 480, 180, 0], 'Andi Wijaya' => [5000, 2200, 0, 200, 54]];

    private const OTHERS = [102400, 22500, 11700, 4096, 2389.2];

    /** Penilai, target, kehadiran, nilai akhir. */
    private const REVIEWS = ['Andi Wijaya' => ['Dimas Prakoso', 104, 98, 4.6], 'Putri Harahap' => ['Dimas Prakoso', 82, 96, 3.9], 'Lestari Ginting' => ['Dimas Prakoso', 91, 100, 4.3], 'Yusuf Lubis' => ['Maria Simbolon', 95, 92, 4.1], 'Joko Santoso' => ['Maria Simbolon', 88, 97, null], 'Rina Siregar' => ['Hendra Lim', 93, 99, null]];

    private int $branch;

    public function run(): void
    {
        $this->branch = DB::table('branches')->where('code', 'MDN')->value('id');
        DB::table('entries')->insert(['type' => 'karyawan', 'code' => 'KAR-199', 'name' => 'Rudi Hutapea', 'data' => json_encode(['ket' => 'Staf gudang', 'jabatan' => 'Staf gudang', 'nik' => 'TRG-060', 'cabang' => 'Medan', 'mulai' => Sample::today()->subDays(420)->toDateString(), 'kontrak' => 'Kontrak'])]);
        foreach (DB::table('entries')->where('type', 'karyawan')->get(['id', 'name', 'data']) as $i => $e) {
            $data = json_decode($e->data, true);
            $shift = isset(self::ROSTER[$e->name]) ? 'Pagi' : ($data['ket'] === 'Sopir' ? 'Sopir' : 'Kantor');
            $boss = self::REVIEWS[$e->name][0] ?? (str_contains($data['ket'], 'gudang') ? 'Maria Simbolon' : ($data['ket'] === 'Direktur' ? null : 'Hendra Lim'));
            DB::table('entries')->where('id', $e->id)->update(['data' => json_encode(array_merge(['jabatan' => $data['ket'], 'atasan' => $boss, 'status_keluarga' => ['Belum menikah', 'Menikah', 'Menikah, 1 anak'][$i % 3]], $data, ['shift' => $shift]), JSON_UNESCAPED_UNICODE)]);
        }
        $people = DB::table('entries')->where('type', 'karyawan')->orderBy('id')->get(['id', 'name', 'data'])->each(fn ($e) => $e->data = json_decode($e->data, true));
        DB::statement('alter table records disable trigger post');
        $this->leave();
        $this->attendance($people);
        $this->payroll($people);
        $this->reviews($people);
        DB::statement('alter table records enable trigger post');
    }

    /** Yang cuti hari ini hanya dua orang, seperti di desain. Cuti lain yang mengenai hari ini dimundurkan. */
    private function leave(): void
    {
        $today = Sample::today();
        DB::statement('alter table records disable trigger user');
        DB::update("update records set data = data || jsonb_build_object('mulai', ((data->>'mulai')::date - 21)::text, 'sampai', ((data->>'sampai')::date - 21)::text) where type = 'cuti' and status = 'approved' and data->>'sampai' >= ?", [$today->toDateString()]);
        $used = [];
        foreach (['Putri Harahap' => ['Cuti tahunan', 4], 'Reza Siahaan' => ['Sakit', 0]] as $name => [$kind, $days]) {
            $id = DB::table('records')->where(['type' => 'cuti', 'status' => 'approved'])->whereNotIn('id', $used)->orderByRaw('party = ? desc', [$name])->orderByDesc('doc_date')->orderByDesc('id')->value('id');
            $used[] = $id;
            DB::table('records')->where('id', $id)->update(['party' => $name, 'data' => json_encode(['karyawan' => $name, 'jenis' => $kind, 'lama' => $days + 1, 'mulai' => $today->toDateString(), 'sampai' => $today->copy()->addDays($days)->toDateString(), 'alasan' => $kind === 'Sakit' ? 'Sakit, ada surat dokter' : 'Liburan keluarga'])]);
        }
        DB::statement('alter table records enable trigger user');
        DB::statement('alter table records disable trigger post');
    }

    private function attendance(iterable $people): void
    {
        $today = Sample::today();
        $away = DB::table('records')->where(['type' => 'cuti', 'status' => 'approved'])->whereRaw("data->>'mulai' is not null")->get(['party', 'data'])->map(fn ($r) => [$r->party, json_decode($r->data)->mulai, json_decode($r->data)->sampai ?? '']);
        $branches = DB::table('branches')->pluck('id', 'name');
        $week = $today->copy()->startOfWeek();
        $rows = [];
        foreach ($people as $n => $p) {
            $usual = $p->data['shift'];
            $place = $usual === 'Kantor' ? 'Kantor '.$p->data['cabang'] : 'Gudang utama';
            $leave = $away->filter(fn ($a) => $a[0] === $p->name);
            for ($day = $today->copy()->startOfMonth()->subMonths(2); $day <= $week->copy()->addDays(6); $day->addDay()) {
                $date = $day->toDateString();
                $roster = isset(self::ROSTER[$p->name]) && $day >= $week ? ['P' => 'Pagi', 'S' => 'Sore', 'M' => 'Malam', '-' => 'Libur'][self::ROSTER[$p->name][$day->dayOfWeekIso - 1]] : null;
                $shift = $roster ?? ($day->isSunday() ? 'Libur' : $usual);
                $in = $out = null;
                if ($day->isSameDay($today)) {
                    $shift = $shift === 'Libur' || isset(self::ROSTER[$p->name]) ? $usual : $shift;
                    $in = array_key_exists($p->name, self::TODAY) ? self::TODAY[$p->name] : [Carbon::parse(Shift::HOURS[$shift][0])->subMinutes(2 + $n * 7 % 19)->format('H:i'), $place];
                } elseif ($day < $today && $shift !== 'Libur' && ! $leave->contains(fn ($l) => $date >= $l[1] && $date <= $l[2]) && ($n * 31 + $day->dayOfYear * 17) % 61 !== 0) {
                    $in = [Carbon::parse(Shift::HOURS[$shift][0])->addMinutes(($n * 13 + $day->dayOfYear * 29) % 23 === 0 ? 6 + $n % 17 : -(1 + ($n * 7 + $day->dayOfYear * 3) % 21))->format('H:i'), $place];
                    $out = Carbon::parse(Shift::HOURS[$shift][1])->addMinutes(($n * 5 + $day->dayOfYear) % 34)->format('H:i');
                }
                $rows[] = ['branch_id' => $branches[$p->data['cabang']], 'employee_id' => $p->id, 'work_date' => $date, 'shift' => $shift, 'check_in' => $in[0] ?? null, 'check_out' => $out, 'place' => $in[1] ?? null, 'correction' => null];
            }
        }
        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('attendances')->insert($chunk);
        }
        foreach ([['Andi Wijaya', 3, '08:30', '17:10', 'Kunjungan pelanggan, lupa absen pulang'], ['Joko Santoso', 4, '07:55', '17:40', 'Ponsel mati saat pulang']] as [$name, $back, $in, $out, $why]) {
            DB::table('attendances')->where('employee_id', DB::table('entries')->where(['type' => 'karyawan', 'name' => $name])->value('id'))->where('work_date', $today->copy()->subDays($back)->toDateString())
                ->update(['correction' => json_encode(['masuk' => $in, 'pulang' => $out, 'alasan' => $why])]);
        }
    }

    /** Dua belas kali gaji dalam setahun. Yang terakhir masih menunggu persetujuan. */
    private function payroll(iterable $people): void
    {
        $known = self::PAY;
        $rest = collect($people)->reject(fn ($p) => isset($known[$p->name]))->values();
        $weight = $rest->map(fn ($p, $i) => 80 + ($i * 37) % 55 + (str_contains($p->data['ket'], 'Manajer') || $p->data['ket'] === 'Direktur' ? 70 : 0));
        $split = array_map(function (float $total) use ($weight) {
            $out = $weight->map(fn ($w) => round($total * $w / $weight->sum(), 1))->all();
            $out[0] = round($out[0] + $total - array_sum($out), 1);

            return $out;
        }, self::OTHERS);
        $lines = [];
        foreach ($people as $p) {
            $at = $rest->search(fn ($r) => $r->id === $p->id);
            [$basic, $extra, $overtime, $cut, $tax] = array_map(fn ($v) => round($v * 1000), $known[$p->name] ?? array_column($split, $at));
            $lines[] = ['karyawan_id' => $p->id, 'karyawan' => $p->name, 'jabatan' => $p->data['ket'], 'rekening' => sprintf('BRI, 0336 xxxx %04d', $p->name === 'Yusuf Lubis' ? 4410 : 1000 + $p->id * 37 % 9000), 'gaji_pokok' => $basic, 'tunjangan' => $extra, 'jam_lembur' => $p->name === 'Yusuf Lubis' ? 12 : (int) round($overtime / 51000), 'lembur' => $overtime,
                'potongan' => $cut, 'pph21' => $tax, 'dibayar' => $basic + $extra + $overtime - $cut - $tax, 'hari_kerja' => 26, 'hadir' => 25];
        }
        DB::table('number_formats')->insert(['doc_type' => 'PYR', 'prefix' => 'PYR', 'yearly' => true]);
        for ($m = 11; $m >= 0; $m--) {
            $month = Sample::today()->startOfMonth()->subMonths($m);
            $day = $m ? $month->copy()->endOfMonth() : Sample::today();
            $id = DB::table('records')->insertGetId(['branch_id' => $this->branch, 'type' => 'gaji', 'prefix' => 'PYR', 'doc_date' => $day->toDateString(), 'party' => $month->translatedFormat('F Y'), 'amount' => array_sum(array_column($lines, 'dibayar')),
                'data' => json_encode(['periode' => $month->format('Y-m'), 'dibayar_pada' => $month->copy()->setDay(min(30, $month->daysInMonth))->toDateString(), 'absen_dikunci' => $month->copy()->setDay(27)->toDateString()])]);
            DB::table('record_lines')->insert(array_map(fn ($l) => ['doc_id' => $id, 'data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $lines));
            foreach ($m ? ['submitted', 'approved', 'posted'] : ['submitted'] as $status) {
                DB::table('records')->where('id', $id)->update(['status' => $status]);
            }
        }
    }

    private function reviews(iterable $people): void
    {
        $today = Sample::today();
        $done = 4;
        foreach ($people as $i => $p) {
            [$by, $target, $present, $score] = self::REVIEWS[$p->name] ?? [$p->data['atasan'] ?? 'Hendra Lim', 78 + $i * 7 % 27, 91 + $i % 10, $done++ < 21 ? round(3.6 + $i * 3 % 13 / 10, 1) : null];
            foreach ([$score, round(3.5 + $i * 5 % 12 / 10, 1)] as $back => $final) {
                if ($p->name === 'Joko Santoso' && $back) {
                    $final = 4.0;
                }
                $start = $today->copy()->startOfQuarter()->subQuarters($back);
                $id = DB::table('records')->insertGetId(['branch_id' => $this->branch, 'type' => 'penilaian', 'prefix' => 'PNL', 'doc_date' => min($today, $start->copy()->endOfQuarter())->toDateString(), 'party' => $p->name, 'data' => json_encode([
                    'karyawan_id' => $p->id, 'periode' => $start->format('Y').'-'.$start->quarter, 'penilai' => $by, 'target' => $target, 'kehadiran' => $present, 'nilai' => $final, 'catatan' => $p->name === 'Joko Santoso' && ! $back ? 'Ramah ke pelanggan. Perlu lebih rapi mengisi bukti terima.' : null,
                ], JSON_UNESCAPED_UNICODE)]);
                $notes = $p->name === 'Joko Santoso' ? ['186 dari 211 pengiriman tepat waktu', '2 laporan kemasan rusak', "$present%, 1 kali terlambat", 'Penilaian dari 3 rekan kerja: 4,4'] : ["$target% dari target", '1 laporan perbaikan', "$present% hadir", 'Penilaian dari 3 rekan kerja: '.str_replace('.', ',', (string) round(3.8 + $i % 10 / 10, 1))];
                $base = (int) round($final ?? 4);
                foreach ($p->name === 'Joko Santoso' ? ['Pengiriman tepat waktu', 'Barang sampai utuh', 'Kehadiran', 'Kerja sama'] : ['Hasil kerja', 'Ketelitian', 'Kehadiran', 'Kerja sama'] as $k => $name) {
                    DB::table('record_lines')->insert(['doc_id' => $id, 'data' => json_encode(['indikator' => $name, 'dasar' => $notes[$k], 'nilai' => $final !== null || $p->name === 'Joko Santoso' ? min(5, $base + ($k === 2 ? 1 : 0)) : null])]);
                }
                if ($final !== null) {
                    DB::table('records')->where('id', $id)->update(['status' => 'posted']);
                }
            }
        }
    }
}
