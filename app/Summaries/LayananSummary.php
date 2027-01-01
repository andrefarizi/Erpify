<?php

namespace App\Summaries;

class LayananSummary extends Summary
{
    public string $title = 'Ringkasan layanan pelanggan';

    public string $about = 'Keluhan dan permintaan pelanggan hari ini';

    public function buttons(): array
    {
        return [['Buat tiket', 'plus', $this->create('tiket')]];
    }

    public function tiles(): array
    {
        $open = $this->latest('tiket', 50, fn ($q) => $q->where('d.status', 'approved'));
        $late = $open->where('stage', 'Telat');
        [$labels, $in] = $this->monthly('tiket');
        $solved = $this->monthly('tiket', "count(*) filter (where d.status = 'posted')")[1];
        $channels = $this->docs('tiket')->whereRaw("d.data->>'saluran' is not null")->where('d.doc_date', '>=', $this->today->copy()->subDays(90)->toDateString())->groupByRaw('1')->orderByRaw('2 desc')->limit(4)->selectRaw("d.data->>'saluran' as name, count(*) as n")->pluck('n', 'name');
        $plans = $this->entries('paket-layanan');
        $kept = $plans->map(fn ($p) => (float) str_replace(',', '.', $p->data['angka'][0][0] ?? '0'))->filter();
        $wait = fn ($d) => $d->data['batas_jawab'] ?? '-';

        return [
            $this->hero('Tiket terbuka', (string) $open->count(), $late->isNotEmpty() ? $late->count().' lewat batas jawab' : 'Semua dijawab tepat waktu', $open->take(2)->map(fn ($d) => [$d->party_name, $d->data['pelanggan'] ?? $d->data['masalah_ket'] ?? '-', null, $d->url])->all(), '1x2'),
            $this->bars('Tiket masuk dan selesai', '', $labels, ['Masuk' => $in, 'Selesai' => $solved]),
            $this->stat('Jawaban pertama', ($plans->first()->data['jawab'] ?? 30).' menit', 'batas paket utama', route('masters.index', 'paket-layanan')),
            $this->ring('Pelanggan puas', 'dijawab tepat waktu', $kept->avg() ?? 100),
            $this->rows('Harus dijawab dulu', $open->take(4)->map(fn ($d) => ["$d->short, $d->party_name", $d->data['pelanggan'] ?? $d->data['masalah_ket'] ?? '-', (str_starts_with($wait($d), 'Telat') ? '!' : '').$wait($d), $d->url])->all()),
            $this->steps('Lewat mana mereka menghubungi', $channels->map(fn ($n) => round($n / max(1, $channels->sum()) * 100).'%')->all()),
            $this->action('Jadwalkan kunjungan', 'calendar', $this->create('kunjungan-teknisi')),
            $this->action('Klaim garansi', 'shield-check', $this->create('klaim-garansi')),
        ];
    }
}
