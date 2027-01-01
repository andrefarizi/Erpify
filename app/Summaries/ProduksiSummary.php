<?php

namespace App\Summaries;

use Illuminate\Support\Carbon;

class ProduksiSummary extends Summary
{
    public string $title = 'Ringkasan produksi';

    public string $about = 'Perintah kerja, bahan, dan hasil hari ini';

    public function buttons(): array
    {
        return [['Rencana minggu ini', null, $this->list('rencana-produksi')], ['Buat perintah produksi', 'plus', $this->create('perintah-produksi')]];
    }

    public function tiles(): array
    {
        $late = $this->count('perintah-produksi', 'late:selesai');
        $running = $this->latest('perintah-produksi', 3, fn ($q) => $q->where('d.status', 'approved'))->map(fn ($d) => [$d->party_name, $d->short.', '.$this->finish($d->data['selesai'] ?? null), $d->data['kemajuan'] ?? null, $d->url])->all();
        $month = $this->docs('hasil-produksi')->where('d.status', 'posted')->where('d.doc_date', '>=', $this->today->copy()->startOfMonth()->toDateString())->selectRaw('sum('.self::num('bagus').') as good, sum('.self::num('rusak').') as bad')->first();
        [$labels, $plan] = $this->monthly('perintah-produksi', 'sum('.self::num('jumlah').')', divide: 1000);
        $made = $this->monthly('hasil-produksi', 'sum('.self::num('bagus').')', divide: 1000)[1];

        return [
            $this->hero('Perintah berjalan', (string) $this->count('perintah-produksi', 'approved'), $late ? "$late terlambat dari jadwal" : 'Semua sesuai jadwal', $running),
            $this->stat('Hasil '.$this->today->translatedFormat('F'), angka($month->good), 'pcs barang jadi', $this->list('hasil-produksi')),
            $this->ring('Hasil bagus', 'target 96%', $month->good + $month->bad > 0 ? $month->good / ($month->good + $month->bad) * 100 : 0),
            $this->bars('Rencana dan hasil', '', $labels, ['Rencana' => $plan, 'Hasil' => $made]),
            $this->meters('Bahan untuk minggu depan', $this->materials()),
            $this->action('Catat pemakaian bahan', 'package', $this->create('pemakaian-bahan')),
            $this->action('Catat hasil', 'check', $this->create('hasil-produksi')),
        ];
    }

    private function finish(?string $time): string
    {
        $at = $time ? Carbon::parse($time) : null;

        return match (true) {
            $at === null => 'belum dijadwalkan', $at->isSameDay($this->today) => 'selesai '.$at->format('H.i'), $at->lt($this->today) => 'telat '.max(1, (int) $at->diffInDays($this->today)).' hari', default => 'selesai '.$at->translatedFormat('j M')
        };
    }

    /** Stok bahan dibandingkan kebutuhan semua perintah yang sedang berjalan, menurut resepnya. */
    private function materials(): array
    {
        $recipes = $this->entries('resep')->keyBy('name');
        $need = [];
        foreach ($this->latest('perintah-produksi', 50, fn ($q) => $q->whereIn('d.status', ['submitted', 'approved'])) as $order) {
            foreach ($recipes[$order->party_name]->data['terkait'] ?? [] as [$item, $qty]) {
                $per = (float) str_replace(['.', ','], ['', '.'], strtok($qty[0], ' '));
                $batch = (float) str_replace('.', '', strtok($recipes[$order->party_name]->data['angka'][0][0] ?? '200', ' ')) ?: 200;
                $need[$item[0]] = ($need[$item[0]] ?? 0) + $per * (float) ($order->data['jumlah'] ?? 0) / $batch;
            }
        }
        arsort($need);
        $stock = $this->stock()->groupBy('p.name')->selectRaw("p.name, sum(s.qty) as qty, lower(max(p.data->>'satuan_dasar')) as unit")->get()->keyBy('name');
        $rows = [];
        foreach (array_slice(array_intersect_key($need, $stock->all()), 0, 4, true) as $name => $qty) {
            $have = (float) ($stock[$name]->qty ?? 0);
            $rows[] = [$name, ($have < $qty / 2 ? '!' : '').angka(round($have)).' dari '.angka(round($qty)), $have / max(1, $qty) * 100, null];
        }

        return $rows;
    }
}
