<?php

namespace App\Http\Controllers\Finance;

use App\Finance\Ledger;
use App\Finance\ManualJournal;
use App\Finance\Reconciliation;
use App\Http\Controllers\Controller;
use App\Support\Cell;
use App\Support\Field;
use App\Support\Period;
use App\Support\Table;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Saldo semua rekening dan uang yang berpindah di antaranya. */
class CashController extends Controller
{
    public function index(Ledger $ledger): View
    {
        Gate::authorize('keuangan.view');
        [$from, $until] = [Period::month()[0], Period::today()->toDateString()];
        $banks = $ledger->banks($until);
        $unmatched = Reconciliation::unmatched();
        $table = new Table(['Rekening' => 0, 'Saldo di buku>' => 180, 'Terakhir dicocokkan' => 200, 'Status' => 170]);
        foreach ($banks as $bank) {
            $left = $unmatched[$bank->id] ?? 0;
            $note = $left ? "$left belum cocok" : 'cocok';
            $table->row([Cell::bold($bank->name, $bank->note), Cell::bold(rupiah($bank->balance)), $bank->matched ? tanggal($bank->matched, 'j M').", $note" : 'Belum pernah', Cell::stamp(ucfirst($note), $left ? 'submitted' : 'posted')], route('reconciliation', ['rekening' => $bank->id]));
        }
        $total = $banks->sum('balance');
        $flow = $ledger->turnover($from, $until);
        $gap = $flow['in'] - $flow['out'];
        $month = tanggal($until, 'F');

        return view('pages.finance.cash', [
            'table' => $table->total(['Total', rupiah($total), null, null]), 'banks' => $banks, 'until' => $until, 'months' => $ledger->monthly(Period::today()),
            'figures' => [
                ['Total saldo', rupiah($total), ($gap < 0 ? 'Turun ' : 'Naik ').singkat(abs($gap)).' bulan ini'],
                ["Uang masuk $month", rupiah($flow['in']), "$flow[ins] transaksi"],
                ["Uang keluar $month", rupiah($flow['out']), "$flow[outs] transaksi"],
            ],
        ]);
    }

    public function transfer(Request $request, Ledger $ledger, ManualJournal $journal): RedirectResponse
    {
        Gate::authorize('jurnal-umum.create');
        $request->merge(['jumlah' => Field::parse('Jumlah|money')->clean($request->input('jumlah'))]);
        $banks = $ledger->banks(today()->toDateString())->keyBy('name');
        $input = $request->validate([
            'dari' => ['required', Rule::in($banks->keys())], 'ke' => ['required', Rule::in($banks->keys()), 'different:dari'],
            'jumlah' => 'required|numeric|gt:0', 'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
        ], ['ke.different' => 'Pilih rekening tujuan yang berbeda.'], ['dari' => 'rekening asal', 'ke' => 'rekening tujuan']);
        if ($input['jumlah'] > $banks[$input['dari']]->balance) {
            return back()->withInput()->withErrors(['jumlah' => 'Saldo '.$input['dari'].' tinggal '.rupiah($banks[$input['dari']]->balance).'.']);
        }
        $journal->post($input['tanggal'], "Pindah dari $input[dari] ke $input[ke]", [$banks[$input['ke']]->code => $input['jumlah'], $banks[$input['dari']]->code => -$input['jumlah']]);

        return back()->with('ok', rupiah($input['jumlah'])." dipindah dari $input[dari] ke $input[ke].");
    }
}
