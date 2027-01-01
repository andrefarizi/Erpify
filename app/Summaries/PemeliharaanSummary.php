<?php

namespace App\Summaries;

use Illuminate\Support\Facades\DB;

class PemeliharaanSummary extends Summary
{
    public string $title = 'Ringkasan pemeliharaan';

    public string $about = 'Kondisi mesin dan pekerjaan teknisi';

    public function buttons(): array
    {
        return [['Lapor kerusakan', 'alert-triangle', $this->create('laporan-kerusakan')]];
    }

    public function tiles(): array
    {
        $machines = $this->entries('peralatan');
        $down = $this->docs('laporan-kerusakan')->where('d.status', 'approved')->whereRaw("d.data->>'mendesak' = 'Berhenti kerja'")->distinct()->count('d.party');
        // Lama pekerjaan dihitung dari menit tiap langkah di perintah kerjanya.
        $hours = "(select coalesce(sum((l.data->>'lama')::numeric), 0) / 60 from record_lines l where l.doc_id = d.id)";
        [$labels, $stopped] = $this->monthly('perintah-kerja', "sum($hours)", where: fn ($q) => $q->whereRaw("coalesce(d.data->>'perlu_mesin_berhenti', 'Ya') = 'Ya'"));
        $month = $this->today->copy()->startOfMonth()->toDateString();
        $parts = (float) $this->docs('suku-cadang')->where('d.status', 'posted')->where('d.doc_date', '>=', $month)->sum('d.amount');
        $outside = (float) $this->docs('servis')->whereIn('d.status', ['approved', 'posted'])->where('d.doc_date', '>=', $month)->sum('d.amount');
        $average = (float) $this->docs('perintah-kerja')->where('d.status', 'posted')->where('d.doc_date', '>=', $this->today->copy()->subDays(90)->toDateString())->avg(DB::raw($hours));
        $urgent = $this->docs('laporan-kerusakan')->whereIn('d.status', ['submitted', 'approved'])->whereRaw("d.data->>'mendesak' = 'Berhenti kerja'")->count();
        $empty = $this->stock()->whereRaw("p.sku like 'SCD-%'")->groupBy('p.id', 'p.min_stock')->havingRaw('sum(s.qty) <= p.min_stock')->get(['p.id'])->count();

        return [
            $this->bars('Jam mesin berhenti', 'Jam per bulan', $labels, ['Jam' => $stopped], mark: true),
            $this->ring('Mesin siap pakai', ($machines->count() - $down).' dari '.$machines->count().' mesin', $machines->count() ? ($machines->count() - $down) / $machines->count() * 100 : 100),
            $this->rows('Perawatan pekan ini', $this->latest('jadwal-perawatan', 6, fn ($q) => $q->where('d.status', 'approved')->whereRaw("d.data->>'berikutnya' >= ?", [$this->today->toDateString()]), "d.data->>'berikutnya', d.id")
                ->map(fn ($d) => [$d->party_name, $d->data['peralatan_ket'] ?? $d->data['pekerjaan'] ?? $d->short, tanggal($d->data['berikutnya'], 'j M'), $d->url])->all(), '1x3'),
            $this->stat('Perintah kerja terbuka', $this->count('perintah-kerja', 'approved'), $urgent ? "$urgent mendesak" : 'tidak ada yang mendesak', $this->list('perintah-kerja', 'Terbuka')),
            $this->steps('Biaya pemeliharaan '.$this->today->translatedFormat('F'), ['Suku cadang' => singkat($parts, true), 'Jasa luar' => singkat($outside, true), 'Total' => singkat($parts + $outside, true)], '3x1'),
            $this->stat('Suku cadang habis', $empty, $empty ? 'perlu dipesan' : 'semua tersedia', $this->list('suku-cadang'), $empty > 0),
            $this->stat('Rata-rata selesai', angka(round($average, 1)).' jam', 'target 6 jam'),
            $this->action('Buat perintah kerja', 'tool', $this->create('perintah-kerja')),
            $this->action('Susun jadwal', 'calendar', $this->create('jadwal-perawatan')),
        ];
    }
}
