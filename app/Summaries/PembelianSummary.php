<?php

namespace App\Summaries;

class PembelianSummary extends Summary
{
    public string $title = 'Ringkasan pembelian';

    public string $about = 'Belanja, persetujuan, dan kiriman yang ditunggu';

    public function buttons(): array
    {
        return [['Buat permintaan', 'plus', $this->create('permintaan')]];
    }

    public function tiles(): array
    {
        [$labels, $values] = $this->monthly('pesanan', "sum({$this->doc('pesanan')->sqlTotal()})", divide: 1e6);
        $arrived = $this->docs('penerimaan')->join('purchase_orders as o', 'o.id', 'd.po_id')->where('d.status', 'posted')->where('d.doc_date', '>=', $this->today->copy()->subDays(30)->toDateString())
            ->selectRaw("count(*) as total, count(*) filter (where d.doc_date <= coalesce((o.data->>'perkiraan_tiba')::date, d.doc_date)) as good")->first();

        return [
            $this->bars('Belanja '.$this->today->year, 'Juta rupiah', $labels, ['Belanja' => array_map(round(...), $values)], '3x2', true),
            $this->hero('Menunggu persetujuan', (string) $this->count('pesanan', 'submitted'), 'Pesanan pembelian', $this->latest('pesanan', 2, fn ($q) => $q->where('d.status', 'submitted'))->map(fn ($d) => [$d->short, $d->party_name, null, $d->url])->all(), '1x2'),
            $this->stat('Belum diterima', $this->count('pesanan', 'approved'), 'pesanan', $this->list('pesanan', 'Disetujui')),
            $this->ring('Tiba tepat waktu', '30 hari terakhir', $arrived->total ? $arrived->good / $arrived->total * 100 : 100),
            $this->rows('Kiriman yang ditunggu', $this->latest('pesanan', 4, fn ($q) => $q->whereRaw("{$this->doc('pesanan')->sqlStatus()} = 'approved'"))->map(fn ($d) => [$d->party_name, $d->number, $this->due($d->data['perkiraan_tiba'] ?? null), $d->url])->all()),
            $this->action('Bandingkan harga', 'clipboard-list', url('perbandingan-harga')),
            $this->action('Retur ke pemasok', 'transfer', $this->create('retur-pembelian')),
        ];
    }
}
