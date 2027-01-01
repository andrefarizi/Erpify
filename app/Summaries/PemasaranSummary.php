<?php

namespace App\Summaries;

use Illuminate\Support\Facades\DB;

class PemasaranSummary extends Summary
{
    public string $title = 'Ringkasan pemasaran';

    public string $about = 'Kampanye, kunjungan sales, dan poin pelanggan';

    public function buttons(): array
    {
        return [['Buat kampanye', 'plus', $this->create('kampanye')]];
    }

    public function tiles(): array
    {
        $active = $this->latest('kampanye', 20, fn ($q) => $q->where('d.status', 'approved'));
        $read = $active->map(fn ($c) => (float) ($c->data['dibaca'] ?? 0))->filter();
        $visits = $this->latest('kunjungan-sales', 4, fn ($q) => $q->where('d.doc_date', $this->today->toDateString()), "d.data->>'waktu'");
        $first = $this->today->copy()->startOfMonth()->subMonths(5);
        $new = DB::table('partners')->where('is_customer', true)->whereRaw("data->>'sejak' >= ?", [$first->toDateString()])->groupByRaw('1')->selectRaw("left(data->>'sejak', 7) as m, count(*) as n")->pluck('n', 'm');
        $labels = $values = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $first->copy()->addMonths($i);
            $labels[] = $month->translatedFormat('M');
            $values[] = (int) ($new[$month->format('Y-m')] ?? 0);
        }
        $points = DB::table('partners')->whereRaw("(data->>'poin')::numeric > 0")->selectRaw("coalesce(sum((data->>'poin')::numeric), 0) as total, count(*) as n")->first();

        return [
            $this->stat('Kampanye aktif', $active->count(), 'dari '.$this->docs('kampanye')->where('d.status', '<>', 'void')->where('d.doc_date', '>=', $this->today->copy()->startOfYear()->toDateString())->count().' tahun ini', $this->list('kampanye')),
            $this->ring('Pesan dibaca', 'rata-rata '.$this->today->translatedFormat('F'), $read->avg() ?? 0),
            $this->hero('Penjualan dari kampanye', singkat($active->sum('amount'), true), 'Biaya '.singkat($this->amount('anggaran-promosi')).' bulan ini', $active->take(2)->map(fn ($c) => [$c->party_name, $c->data['kampanye_ket'] ?? $c->short, singkat($c->amount, true), $c->url])->all()),
            $this->rows('Kunjungan sales hari ini', $visits->map(fn ($v) => [$v->party_name, ($v->data['sales'] ?? '-').', '.str_replace(':', '.', substr($v->data['waktu'] ?? '', 11, 5)), $v->state === 'posted' ? '#Selesai' : '#Nanti', $v->url])->all()),
            $this->bars('Pelanggan baru', 'Per bulan', $labels, ['Pelanggan' => $values], mark: true),
            $this->stat('Poin belum ditukar', angka($points->total), "dari $points->n pelanggan", $this->list('penukaran-poin')),
            $this->action('Tukar poin', 'refresh', $this->create('penukaran-poin')),
        ];
    }
}
