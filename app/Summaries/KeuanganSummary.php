<?php

namespace App\Summaries;

use App\Finance\Ledger;
use App\Finance\OpenBills;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KeuanganSummary extends Summary
{
    public string $title = 'Ringkasan keuangan';

    public function __construct()
    {
        parent::__construct();
        $this->about = 'Posisi keuangan per '.$this->today->translatedFormat('j F Y');
    }

    public function buttons(): array
    {
        return [['Lihat laporan', null, url('laporan')], ['Catat transaksi', 'plus', $this->create('jurnal-umum')]];
    }

    public function tiles(): array
    {
        $today = $this->today->toDateString();
        $ledger = Ledger::here();
        $banks = $ledger->banks($today);
        $flow = $ledger->turnover($this->today->copy()->startOfMonth()->toDateString(), $today);
        $monthly = $ledger->monthly($this->today);
        [$sales, $bills] = [new OpenBills('faktur'), new OpenBills('tagihan-pemasok')];
        $due = $bills->dueWithin(7)->take(3)->map(fn ($b) => [$b->party, 'Jatuh tempo '.tanggal($b->due, 'j M'), rupiah($b->rest), route('documents.show', ['tagihan-pemasok', $b->id])])->values()->all();
        $payroll = DB::table('records')->where(['type' => 'gaji', 'branch_id' => session('branch_id'), 'status' => 'submitted'])->orderByDesc('id')->first(['id', 'amount', 'party', 'data']);
        if ($payroll) {
            $due[] = ['Gaji '.strtok($payroll->party, ' '), DB::table('record_lines')->where('doc_id', $payroll->id)->count().' karyawan, '.tanggal(json_decode($payroll->data)->dibayar_pada, 'j M'), rupiah($payroll->amount), null];
        }
        $change = $flow['in'] - $flow['out'];

        return [
            $this->hero('Kas dan bank', singkat($banks->sum('balance')), ($change < 0 ? 'Turun ' : 'Naik ').singkat(abs($change)), $banks->take(2)->map(fn ($b) => [$b->name, rupiah($b->balance), null, url('kas-bank')])->all(), '1x2'),
            $this->bars('Uang masuk dan keluar', 'Juta rupiah', array_map(fn ($m) => Carbon::parse("$m-01")->translatedFormat('M'), array_keys($monthly)), ['Masuk' => array_map(fn ($m) => round($m[0] / 1e6), array_values($monthly)), 'Keluar' => array_map(fn ($m) => round($m[1] / 1e6), array_values($monthly))]),
            $this->stat('Piutang', singkat($sales->total()), singkat($sales->late()->sum('rest'), true).' lewat tempo', url('piutang')),
            $this->stat('Hutang', singkat($bills->total()), singkat($bills->late()->sum('rest'), true).' lewat tempo', url('hutang')),
            $this->rows('Harus dibayar minggu ini', $due),
            $this->steps('Tutup buku '.$this->today->translatedFormat('F'), [
                'Jurnal draf' => $this->count('jurnal-umum', 'draft'), 'Belum cocok' => DB::table('bank_mutations')->whereNull('record_id')->count(),
                'Penyusutan' => DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')->where(['j.branch_id' => session('branch_id'), 'a.code' => '1590'])->where('j.entry_date', '>=', $this->today->copy()->startOfMonth()->toDateString())->exists() ? 'Sudah' : 'Belum',
            ]),
            $this->action('Laba rugi', 'file-text', url('laporan/laba-rugi')),
            $this->action('Cocokkan bank', 'check', url('rekonsiliasi')),
        ];
    }
}
