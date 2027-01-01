<?php

namespace App\Summaries;

use App\People\Attendance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SdmSummary extends Summary
{
    public string $title = 'Ringkasan SDM';

    public string $about = 'Kehadiran dan tugas tim hari ini';

    public function buttons(): array
    {
        return [['Tambah karyawan', 'plus', Gate::allows('sdm.create') ? route('masters.create', 'karyawan') : null]];
    }

    public function tiles(): array
    {
        $day = Attendance::on($this->today);
        $away = $day->whereIn('status', ['Cuti', 'Sakit', 'Izin'])->merge($day->where('status', 'Belum absen'));
        $kinds = $day->whereIn('status', ['Cuti', 'Sakit', 'Izin', 'Belum absen'])->countBy('status')->map(fn ($n, $k) => $n.' '.lcfirst($k));
        $week = Attendance::presentPerDay($this->today, 6);
        $payroll = Gate::allows('gaji.view') ? DB::table('records')->where(['type' => 'gaji', 'branch_id' => session('branch_id')])->orderByDesc('doc_date')->first(['id', 'amount', 'party', 'data']) : null;
        $claims = $this->docs('klaim')->where('d.status', 'submitted')->selectRaw('count(*) as n, sum(d.amount) as total')->first();

        return array_filter([
            $this->hero('Hadir hari ini', $day->whereNotNull('check_in')->count().' dari '.$day->count(), $kinds->implode(', ') ?: 'Semua hadir', $away->take(3)->map(fn ($p) => [
                $p->name, match ($p->status) {
                    'Belum absen' => "Belum absen, shift ".lcfirst($p->shift), default => "$p->status, kembali ".Carbon::parse($p->leave_until)->addDay()->translatedFormat('j M')
                }, $p->leave_days ? "$p->leave_days hari" : '-', url('kehadiran'),
            ])->all()),
            $payroll ? $this->stat('Gaji '.strtok($payroll->party, ' '), singkat($payroll->amount, true), 'dibayar '.tanggal(json_decode($payroll->data)->dibayar_pada, 'j M'), url('penggajian')) : null,
            $this->stat('Klaim menunggu', $claims->n, $claims->n ? rupiah($claims->total) : 'semua sudah diputuskan', $this->list('klaim', 'Menunggu')),
            $this->bars('Kehadiran per hari', 'Orang', array_keys($week), ['Hadir' => array_values($week)]),
            $this->rows('Yang akan datang', $this->upcoming()),
            $this->action('Ajukan cuti', 'calendar', $this->create('cuti')),
            $this->action('Slip gaji', 'file-text', Gate::allows('gaji.view') ? url('penggajian') : null),
        ]);
    }

    /** Kontrak habis, ulang tahun, dan penilaian dalam 60 hari ke depan. */
    private function upcoming(): array
    {
        $rows = [];
        foreach ($this->entries('karyawan') as $p) {
            if (($p->data['kontrak'] ?? '') === 'Kontrak' && isset($p->data['mulai'])) {
                $end = Carbon::parse($p->data['mulai'])->setYear($this->today->year);
                $rows[] = ["Kontrak $p->name habis", ($end->lt($this->today) ? $end->addYear() : $end)->subDay(), $p->id];
            }
            if (isset($p->data['tanggal_lahir'])) {
                $birthday = Carbon::parse($p->data['tanggal_lahir'])->setYear($this->today->year);
                $rows[] = ["Ulang tahun $p->name", $birthday->lt($this->today) ? $birthday->addYear() : $birthday, $p->id];
            }
        }
        $quarter = $this->today->copy()->endOfQuarter();
        $rows[] = ["Penilaian triwulan $quarter->quarter", $quarter->addDays(15)->startOfDay(), null];

        return collect($rows)->sortBy(fn ($r) => $r[1]->timestamp)->filter(fn ($r) => $r[1]->gte($this->today))->take(3)
            ->map(fn ($r) => [$r[0], $r[1]->translatedFormat('j F Y'), ((int) $this->today->diffInDays($r[1])).' hari', $r[2] ? route('masters.show', ['karyawan', $r[2]]) : url('penilaian')])->values()->all();
    }
}
