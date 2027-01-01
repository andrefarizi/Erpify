<?php

namespace App\Summaries;

use App\Documents\Inbox;
use App\Finance\Ledger;
use App\Finance\OpenBills;
use App\Support\Modules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Halaman pertama setelah masuk. Kotak yang datanya tidak boleh dilihat pengguna tidak ditampilkan. */
class HomeSummary extends Summary
{
    public string $title = 'Ringkasan';

    public function date(): string
    {
        return $this->today->translatedFormat('l, j F Y');
    }

    public function tiles(): array
    {
        $finance = Gate::allows('keuangan.view');
        $sales = Gate::allows('penjualan.view') ? $this->sales(12) : [];
        $tiles = [$this->inbox()];
        if ($sales) {
            [$before, $now] = array_slice(array_values($sales), -2);
            $tiles[] = $this->stat('Penjualan '.$this->today->translatedFormat('F'), rupiah($now), $this->change($now, $before), route('modules.show', 'penjualan'), size: '2x1');
        }
        if ($finance) {
            $ledger = Ledger::here();
            $late = (new OpenBills('faktur'))->late();
            $tiles[] = $this->stat('Kas dan bank', singkat($ledger->cash($this->today->toDateString())), $ledger->banks($this->today->toDateString())->count().' rekening', url('kas-bank'));
            $tiles[] = $this->stat('Piutang lewat tempo', singkat($late->sum('rest'), true), $late->count().' faktur', url('piutang'), $late->isNotEmpty());
        }
        if ($sales) {
            $tiles[] = $this->bars('Penjualan '.$this->today->year, 'Juta rupiah', array_keys($sales), ['Penjualan' => array_map(fn ($v) => round($v / 1e6), array_values($sales))], '3x2', true);
        }
        if (Gate::allows('stock.view')) {
            $low = $this->low(4);
            $tiles[] = $this->meters('Stok hampir habis', $low->map(fn ($p) => [$p->name, ($p->qty / $p->min_stock < 0.5 ? '!' : '').angka($p->qty).' dari '.angka($p->min_stock), $p->qty / $p->min_stock * 100, url("kartu-stok/$p->id")])->all(), '1x2');
        }
        $open = [];
        foreach (['Belum diterima' => ['pesanan', 'approved'], 'Belum dikirim' => ['pesanan-penjualan', 'approved'], 'Belum dibayar' => ['tagihan-pemasok', 'approved']] as $label => [$type, $rule]) {
            Gate::allows($this->doc($type)->ability('view')) && $open[$label] = $this->count($type, $rule);
        }
        $open && $tiles[] = $this->steps('Dokumen yang belum selesai', $open);

        return [...$tiles, $this->action('Buat permintaan', 'shopping-cart', $this->create('permintaan')), $this->action('Terima barang', 'inbox', $this->create('penerimaan')),
            ...Gate::allows('kasir.create') && Gate::denies('pembelian.create') ? [$this->action('Layar kasir', 'cash-register', route('cashier'))] : []];
    }

    private function inbox(): array
    {
        $waiting = app(Inbox::class)->waiting(Auth::id());
        $late = $waiting->filter(fn ($d) => $d->created_at < $this->today->copy()->subDay()->endOfDay()->toDateTimeString())->count();
        $docs = Modules::documents();

        return $this->hero('Menunggu tindakan Anda', (string) $waiting->count(), $late ? "$late di antaranya sudah lebih dari sehari" : 'Tidak ada yang terlambat', $waiting->sortByDesc('created_at')->take(3)
            ->map(fn ($d) => [($docs[$d->type]->flow === 'approval' ? 'Setujui' : 'Posting')." {$docs[$d->type]->one} ".self::short($d->number), $d->party, $d->total === null ? null : rupiah($d->total), route('documents.show', [$d->type, $d->id])])->all());
    }
}
