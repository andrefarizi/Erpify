<?php

namespace App\Summaries;

use Illuminate\Support\Facades\Gate;

class KasirSummary extends Summary
{
    public string $title = 'Ringkasan kasir';

    public function __construct()
    {
        parent::__construct();
        $this->about = 'Penjualan toko hari ini, '.$this->today->translatedFormat('j F Y');
    }

    public function buttons(): array
    {
        return [['Buka layar kasir', 'cash-register', Gate::allows('kasir.create') ? route('cashier') : null]];
    }

    public function tiles(): array
    {
        $on = fn (string $date) => $this->docs('transaksi')->where(['d.doc_date' => $date, 'd.status' => 'posted']);
        $today = $this->today->toDateString();
        $sum = $on($today)->selectRaw("count(*) as n, coalesce(sum(d.amount), 0) as total, coalesce(sum(d.amount) filter (where d.data->>'bayar' <> 'Tunai'), 0) as card")->first();
        $previous = $this->docs('transaksi')->where('d.doc_date', '<', $today)->where('d.status', 'posted')->max('d.doc_date');
        $before = $previous ? (float) $on($previous)->avg('d.amount') : 0;
        $average = $sum->n ? $sum->total / $sum->n : 0;
        $desks = $on($today)->groupByRaw('1, 2')->orderByRaw('sum(d.amount) desc')->limit(3)->selectRaw("d.data->>'mesin' as mesin, d.data->>'kasir' as kasir, count(*) as n, sum(d.amount) as total")->get();
        $hours = $on($today)->groupByRaw('1')->selectRaw("substr(d.data->>'waktu', 12, 2) as hour, sum(d.amount) / 1000000 as total")->pluck('total', 'hour');
        $best = $on($today)->join('record_lines as l', 'l.doc_id', 'd.id')->leftJoin('products as p', 'p.sku', 'l.data->sku')->groupByRaw('1, 2')->orderByRaw('3 desc')->limit(4)
            ->selectRaw("l.data->>'barang' as name, l.data->>'sku' as sku, sum((l.data->>'jumlah')::numeric) as qty, lower(max(p.data->>'satuan_dasar')) as unit")->get();
        $labels = array_map(fn ($h) => sprintf('%02d', $h), range(9, 17));
        $values = array_map(fn ($h) => round($hours[$h] ?? 0, 1), $labels);
        $open = $this->count('buka-kasir', 'approved');

        return [
            $this->hero('Penjualan hari ini', rupiah($sum->total), angka($sum->n)." transaksi, $open kasir buka", $desks->map(fn ($d) => ["$d->mesin, $d->kasir", "$d->n transaksi", rupiah($d->total), null])->all()),
            $this->stat('Rata-rata belanja', singkat($average, true), $before ? ($average >= $before ? 'naik ' : 'turun ').singkat(abs($average - $before)) : 'per transaksi'),
            $this->ring('Bayar non tunai', 'QRIS dan kartu', $sum->total > 0 ? $sum->card / $sum->total * 100 : 0),
            $this->bars('Penjualan per jam', 'Juta rupiah', $labels, ['Penjualan' => $values], mark: (int) array_search(max($values), $values)),
            $this->rows('Paling laku hari ini', $best->map(fn ($b) => [$b->name, $b->sku, angka($b->qty).' '.($b->unit ?: 'pcs'), null])->all()),
            $this->action('Retur barang', 'transfer', $this->create('retur-kasir')),
            $this->action('Tutup kasir', 'lock', $this->create('tutup-kasir')),
        ];
    }
}
