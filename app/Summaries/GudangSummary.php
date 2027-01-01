<?php

namespace App\Summaries;

use Illuminate\Support\Facades\DB;

class GudangSummary extends Summary
{
    public string $title = 'Ringkasan gudang';

    public string $about = 'Stok, pergerakan, dan tugas gudang hari ini';

    public function buttons(): array
    {
        return [['Transfer stok', null, $this->create('transfer')], ['Mulai hitung stok', 'plus', $this->create('stok-opname')]];
    }

    public function tiles(): array
    {
        $today = $this->today->toDateString();
        [$labels, $in, $out] = $this->movement();
        $racks = DB::table('warehouses')->where(['branch_id' => session('branch_id'), 'is_active' => true])->orderBy('id')->first(['name', 'data']);
        $value = $this->stock();
        $expiring = DB::table('batch_stock as b')->join('warehouses as w', 'w.id', 'b.warehouse_id')->where('w.branch_id', session('branch_id'))->where('b.rest', '>', 0)->whereBetween('b.expires_on', [$today, $this->today->copy()->addDays(30)->toDateString()])->distinct()->count('b.product_id');
        $opname = $this->latest('stok-opname', 1, fn ($q) => $q->where('d.status', 'posted'))->first();
        $counted = $opname ? collect(DB::table('record_lines')->where('doc_id', $opname->id)->pluck('data'))->map(fn ($l) => json_decode($l, true)) : collect();
        $expected = $counted->sum('catatan_sistem');

        return [
            $this->bars('Barang masuk dan keluar', 'Dus', $labels, ['Masuk' => $in, 'Keluar' => $out]),
            $this->stat('Nilai persediaan', singkat((clone $value)->sum('s.value')), (clone $value)->where('w.name', 'not like', 'Karantina%')->distinct()->count('w.id').' gudang', url('stok')),
            $this->meters('Hampir habis', $this->low(7)->map(fn ($p) => [$p->name, ($p->qty / $p->min_stock < 0.5 ? '!' : '').angka($p->qty), $p->qty / $p->min_stock * 100, url("kartu-stok/$p->id")])->all(), '1x3'),
            $this->ring('Rak terisi', $racks->name, (float) (json_decode($racks->data)->terisi ?? 0)),
            $this->steps('Tugas hari ini', [
                'Diterima' => $this->docs('penerimaan')->where(['d.status' => 'posted', 'd.doc_date' => $today])->count(), 'Disimpan ke rak' => $this->docs('penerimaan')->join('goods_receipt_lines as l', 'l.doc_id', 'd.id')->where(['d.status' => 'posted', 'd.doc_date' => $today])->count(),
                'Diambil' => $this->count('pesanan-penjualan', 'approved'), 'Dikirim' => $this->docs('surat-jalan')->where('d.doc_date', $today)->whereIn('d.status', ['approved', 'posted'])->count(),
            ], '3x1'),
            $this->stat('Kedaluwarsa 30 hari', $expiring, 'produk', url('kedaluwarsa'), $expiring > 0),
            $this->stat('Opname terakhir', $expected ? angka(round(100 - $counted->sum(fn ($l) => abs($l['selisih'] ?? 0)) / $expected * 100, 1)).'%' : '-', $opname ? 'cocok, '.tanggal($opname->doc_date, 'j M') : 'belum pernah', $opname?->url),
            $this->action('Kartu stok', 'clipboard-list', url('kartu-stok')),
            $this->action('Penyesuaian', 'pencil', $this->create('penyesuaian')),
        ];
    }

    /** @return array{0: list<string>, 1: list<float>, 2: list<float>} bulan, dus masuk, dus keluar */
    private function movement(): array
    {
        $first = $this->today->copy()->startOfMonth()->subMonths(5);
        $found = DB::table('stock_movements as m')->join('warehouses as w', 'w.id', 'm.warehouse_id')->join('product_units as u', 'u.product_id', 'm.product_id')->join('units as n', 'n.id', 'u.unit_id')
            ->where(['w.branch_id' => session('branch_id'), 'n.name' => 'Dus'])->where('m.moved_on', '>=', $first->toDateString())->where('m.source_type', '<>', 'stock_transfers')
            ->groupByRaw('1')->selectRaw("to_char(m.moved_on, 'YYYY-MM') as m, sum(greatest(m.qty, 0) / u.factor) as masuk, sum(greatest(-m.qty, 0) / u.factor) as keluar")->get()->keyBy('m');
        $out = [[], [], []];
        for ($i = 0; $i < 6; $i++) {
            $month = $first->copy()->addMonths($i);
            $row = $found[$month->format('Y-m')] ?? null;
            $out[0][] = $month->translatedFormat('M');
            $out[1][] = round($row->masuk ?? 0);
            $out[2][] = round($row->keluar ?? 0);
        }

        return $out;
    }
}
