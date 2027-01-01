<?php

namespace App\Summaries;

class KontrakSummary extends Summary
{
    public string $title = 'Ringkasan kontrak dan surat';

    public string $about = 'Kontrak, izin, surat, dan tugas rapat';

    public function buttons(): array
    {
        return [['Buat kontrak', 'plus', $this->create('kontrak')]];
    }

    public function tiles(): array
    {
        $contracts = $this->latest('kontrak', 200, fn ($q) => $q->where('d.status', 'approved'));
        $ending = $contracts->filter(fn ($c) => isset($c->data['berakhir']) && $c->data['berakhir'] >= $this->today->toDateString())->sortBy('data.berakhir')->take(5);
        $letters = $this->latest('surat-masuk', 50, fn ($q) => $q->where('d.status', 'approved'));
        $meetings = $this->latest('notulen', 200, fn ($q) => $q->where('d.doc_date', '>=', $this->today->copy()->startOfMonth()->toDateString())->where('d.status', '<>', 'void'));
        $tasks = $meetings->map(fn ($m) => sscanf($m->data['tugas'] ?? '0 dari 0', '%d dari %d'));

        return [
            $this->rows('Hampir habis', $ending->map(fn ($c) => [$c->data['tentang'] ?? $c->data['pihak_ket'] ?? $c->short, $c->party_name.', sampai '.tanggal($c->data['berakhir']), (($days = (int) $this->today->diffInDays($c->data['berakhir'])) <= 30 ? '!' : '')."$days hari", $c->url])->values()->all(), '3x2'),
            $this->hero('Surat perlu dibalas', (string) $letters->count(), 'Paling lama dibalas 3 hari kerja', $letters->take(2)->map(fn ($l) => [$l->party_name, $l->data['perihal'] ?? $l->data['pengirim_ket'] ?? '-', null, $l->url])->all(), '1x2'),
            $this->stat('Kontrak aktif', $contracts->count(), 'nilai '.singkat($contracts->sum('amount')), $this->list('kontrak', 'Aktif')),
            $this->stat('Izin aktif', $this->entries('izin')->count(), 'perizinan usaha', route('masters.index', 'izin')),
            $this->steps('Rapat bulan ini', ['Rapat' => $meetings->count(), 'Tugas' => (int) $tasks->sum(1), 'Belum jalan' => (int) $tasks->sum(fn ($t) => $t[1] - $t[0])], '2x2'),
            $this->action('Catat surat masuk', 'mail', $this->create('surat-masuk')),
            $this->action('Tulis surat', 'pencil', $this->create('surat-keluar')),
        ];
    }
}
