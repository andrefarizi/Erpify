<?php

namespace App\Summaries;

class ArmadaSummary extends Summary
{
    public string $title = 'Ringkasan armada';

    public string $about = 'Kendaraan, rute, dan biaya hari ini';

    public function buttons(): array
    {
        return [['Susun rencana muat', 'plus', $this->create('rencana-muat')]];
    }

    public function tiles(): array
    {
        $month = [$this->today->copy()->startOfMonth()->toDateString(), $this->today->toDateString()];
        $trucks = $this->entries('kendaraan');
        $running = $this->latest('rencana-muat', 20, fn ($q) => $q->where('d.status', 'approved'));
        $points = $running->map(fn ($r) => array_map(intval(...), explode('/', $r->data['terkirim'] ?? '0/0') + [1 => 0]));
        [$done, $all] = [$points->sum(0), $points->sum(1)];
        $cost = fn (string $type) => (float) $this->docs($type)->whereBetween('d.doc_date', $month)->whereNotIn('d.status', ['draft', 'rejected', 'void'])->sum('d.amount');
        [$fuel, $service] = [$cost('bbm'), $cost('servis')];
        $drops = $this->docs('surat-jalan')->whereBetween('d.doc_date', $month)->whereIn('d.status', ['approved', 'posted'])->count();
        $limit = $this->today->copy()->addDays(30)->toDateString();
        $expiring = $trucks->filter(fn ($t) => ($t->data['stnk'] ?? '9') <= $limit)->count();
        $inService = $this->latest('servis', 5, fn ($q) => $q->where('d.status', 'approved'));
        $ontime = $this->docs('rencana-muat')->whereIn('d.status', ['approved', 'posted'])->where('d.doc_date', '>=', $this->today->copy()->subDays(30)->toDateString())->selectRaw("count(*) as n, count(*) filter (where coalesce(d.stage, '') <> 'Telat') as good")->first();

        return [
            $this->hero('Di jalan sekarang', $running->count().' dari '.$trucks->count(), ($late = $running->where('stage', 'Telat')->count()) ? "$late telat dari jadwal" : 'Semua sesuai jadwal', $running->take(3)->map(fn ($r, $i) => [
                implode(', ', array_filter([$r->data['kendaraan'] ?? strtok($r->data['rute_ket'] ?? '', ','), $r->data['pengemudi'] ?? null])), "Rute $r->party_name, {$points[$i][0]} dari {$points[$i][1]} titik", isset($r->data['berangkat']) ? substr($r->data['berangkat'], 11, 2).'.'.substr($r->data['berangkat'], 14, 2) : null, $r->url,
            ])->all()),
            $this->stat('Terkirim hari ini', $done, "dari $all titik", $this->list('rencana-muat')),
            $this->meters('Muatan hari ini', $trucks->take(7)->map(function ($t) use ($running, $inService) {
                $load = $running->first(fn ($r) => str_contains(json_encode($r->data), $t->name));
                $capacity = (float) ($t->data['daya_angkut'] ?? 4000) ?: 4000;
                $percent = $load ? min(100, round(($load->data['muatan'] ?? 0) / $capacity * 100)) : 0;

                return [$t->name, $load ? "$percent%" : ($inService->contains(fn ($s) => ($s->data['kendaraan'] ?? '') === $t->name) ? 'Servis' : 'Kosong'), $percent, route('masters.show', ['kendaraan', $t->id])];
            })->all(), '1x3'),
            $this->ring('Tepat waktu', '30 hari terakhir', $ontime->n ? $ontime->good / $ontime->n * 100 : 100),
            $this->steps('Biaya '.$this->today->translatedFormat('F'), ['BBM' => singkat($fuel, true), 'Servis' => singkat($service, true), 'Insiden' => singkat($cost('insiden'), true), 'Per titik kirim' => rupiah($drops ? round(($fuel + $service) / $drops, -2) : 0)], '3x1'),
            $this->stat('STNK segera habis', $expiring, 'dalam 30 hari', route('masters.index', 'kendaraan'), $expiring > 0),
            $this->stat('Harus diservis', $inService->count(), $inService->pluck('data.kendaraan')->filter()->implode(', ') ?: 'tidak ada', $this->list('servis')),
            $this->action('Isi BBM', 'truck', $this->create('bbm')),
            $this->action('Lapor insiden', 'alert-triangle', $this->create('insiden')),
        ];
    }
}
