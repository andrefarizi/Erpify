<?php

namespace App\Summaries;

use App\Finance\OpenBills;
use Illuminate\Support\Facades\DB;

class PenjualanSummary extends Summary
{
    public string $title = 'Ringkasan penjualan';

    public function __construct()
    {
        parent::__construct();
        $this->about = 'Penjualan '.$this->today->translatedFormat('F Y').', cabang '.session('branch');
    }

    public function buttons(): array
    {
        return [['Buat pesanan', 'plus', $this->create('pesanan-penjualan')]];
    }

    public function tiles(): array
    {
        $month = $this->today->translatedFormat('F');
        $start = $this->today->copy()->startOfMonth();
        [$before, $now] = array_values($this->sales(2));
        // Target perusahaan disimpan di data induk perusahaan. Bila belum diisi, dipakai bulan lalu ditambah 10%.
        $target = (float) (json_decode(DB::table('companies')->value('data') ?? '{}', true)['target_penjualan'] ?? 0) ?: $before * 1.1;
        $invoices = fn () => $this->docs('faktur')->where('d.doc_date', '>=', $start->toDateString())->whereIn('d.status', ['approved', 'posted']);
        $top = $invoices()->groupBy('d.party')->orderByRaw('sum(d.amount) desc')->limit(3)->selectRaw('d.party, count(*) as n, sum(d.amount) as total')->get();
        $products = $invoices()->join('record_lines as l', 'l.doc_id', 'd.id')->groupByRaw('1')->orderByRaw('2 desc')->limit(5)->selectRaw("l.data->>'barang' as name, sum((l.data->>'total')::numeric) as total")->pluck('total', 'name');
        $weeks = $invoices()->groupByRaw('1')->selectRaw("least(4, (extract(day from d.doc_date)::int - 1) / 7 + 1) as week, sum(d.amount) / 1.11 as total")->pluck('total', 'week');
        $late = (new OpenBills('faktur'))->late();

        return [
            $this->stat('Pesanan bulan ini', $this->docs('pesanan-penjualan')->where('d.doc_date', '>=', $start->toDateString())->whereNotIn('d.status', ['draft', 'void'])->count(), $this->count('pesanan-penjualan', 'approved').' belum dikirim', $this->list('pesanan-penjualan')),
            $this->ring("Target $month", 'dari '.singkat($target), $target ? $now / $target * 100 : 0),
            $this->hero("Penjualan $month", rupiah($now), $this->change($now, $before), $top->map(fn ($r) => [$r->party, "$r->n faktur", singkat($r->total, true), route('documents.index', ['faktur', 'q' => $r->party])])->all()),
            $this->ranks('Produk terlaris', $products->map(floatval(...))->all(), fn ($v) => singkat($v, true)),
            $this->bars('Penjualan per minggu', 'Juta rupiah', ['1', '2', '3', '4'], ['Penjualan' => array_map(fn ($w) => round(($weeks[$w] ?? 0) / 1e6), [1, 2, 3, 4])], mark: true),
            $this->stat('Lewat jatuh tempo', $late->count(), 'faktur, '.singkat($late->sum('rest'), true), url('piutang'), $late->isNotEmpty()),
            $this->action('Kirim pesanan', 'truck-delivery', $this->create('surat-jalan')),
        ];
    }
}
