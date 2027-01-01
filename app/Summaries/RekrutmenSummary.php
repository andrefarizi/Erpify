<?php

namespace App\Summaries;

use Illuminate\Support\Facades\DB;

class RekrutmenSummary extends Summary
{
    public string $title = 'Ringkasan rekrutmen';

    public string $about = 'Lowongan, pelamar, dan pelatihan';

    public function buttons(): array
    {
        return [['Buka lowongan', 'plus', $this->create('permintaan-karyawan')]];
    }

    public function tiles(): array
    {
        $new = $this->latest('lamaran', 100, fn ($q) => $q->where('d.status', 'submitted'));
        $fit = $new->filter(fn ($l) => (float) ($l->data['kecocokan'] ?? 0) >= 80)->count();
        $people = $this->entries('kandidat')->countBy(fn ($c) => $c->data['stage'] ?? 'Baru');
        $stages = collect(['Lamaran baru' => $new->count(), 'Wawancara' => $this->count('lamaran', 'approved'), 'Ditawari' => $this->count('penawaran-kerja', 'approved'), 'Diterima' => $this->docs('penawaran-kerja')->where('d.status', 'posted')->where('d.doc_date', '>=', $this->today->copy()->subDays(90)->toDateString())->count()]);
        $filled = $this->docs('permintaan-karyawan')->where('d.status', 'posted')->whereRaw("d.data->>'mulai' is not null")->avg(DB::raw("greatest(0, left(d.data->>'mulai', 10)::date - d.doc_date)"));
        $training = $this->latest('pelatihan', 30, fn ($q) => $q->where('d.doc_date', '>=', $this->today->copy()->startOfMonth()->toDateString()));

        return [
            $this->hero('Lamaran baru', (string) $new->count(), "$fit cocok dengan syarat", $new->take(2)->map(fn ($l) => [$l->party_name, $l->data['lowongan'] ?? $l->data['kandidat_ket'] ?? '-', null, $l->url])->all(), '1x2'),
            $this->ranks('Pelamar di tiap tahap', $stages->all()),
            $this->stat('Lowongan buka', $this->count('permintaan-karyawan', 'approved'), $people->sum().' kandidat tersimpan', $this->list('permintaan-karyawan')),
            $this->stat('Lama mengisi', round($filled ?? 0).' hari', 'target 25 hari'),
            $this->rows('Wawancara berikutnya', $this->latest('lamaran', 4, fn ($q) => $q->where('d.status', 'approved'))->map(fn ($l) => [$l->party_name, $l->data['kandidat_ket'] ?? $l->data['lowongan'] ?? '-', $l->data['berikutnya'] ?? '-', $l->url])->all()),
            $this->steps('Pelatihan '.$this->today->translatedFormat('F'), ['Terdaftar' => (int) $training->sum('data.peserta'), 'Hadir' => (int) $training->where('state', 'posted')->sum('data.peserta'), 'Lulus' => (int) $training->sum('data.lulus')], arrows: true),
            $this->action('Jadwalkan wawancara', 'calendar', $this->list('lamaran', 'Baru')),
            $this->action('Buat pelatihan', 'users', $this->create('pelatihan')),
        ];
    }
}
