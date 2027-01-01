<?php

namespace App\Http\Controllers\Finance;

use App\Finance\Ledger;
use App\Finance\Reconciliation;
use App\Http\Controllers\Controller;
use App\Support\Cell;
use App\Support\Modules;
use App\Support\Table;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function __construct(private readonly Reconciliation $matcher, private readonly Ledger $ledger) {}

    public function show(Request $request): View
    {
        Gate::authorize('keuangan.view');
        $banks = $this->ledger->banks(today()->toDateString())->keyBy('id');
        $bank = $banks[$request->integer('rekening')] ?? $banks[Reconciliation::unmatched()->keys()->first()] ?? $banks->first() ?? abort(404);
        $rows = $this->matcher->rows($bank->id);
        $open = $rows->whereNull('record_id');
        $bills = [];
        $table = new Table(['Tanggal' => 100, 'Mutasi bank' => 320, 'Nilai bank' => 140, 'Catatan di buku' => 230, 'Nilai buku' => 140, 'Status' => 0]);
        foreach ($rows as $m) {
            $sign = $m->amount > 0 ? 1 : -1;
            $guess = $m->record_id || $m->account ? null : $this->matcher->candidates($m, $bills[$sign] ??= Reconciliation::bills($sign))[0] ?? null;
            $sure = $guess && round($guess['amount'], 2) === round(abs($m->amount), 2);
            $note = $m->record_id ? ($m->auto ? 'Cocok otomatis' : 'Dicocokkan sendiri') : ($sure ? "Kemungkinan dari $guess[party]" : 'Belum ada di buku');
            $link = fn (string $what) => route('reconciliation', ['rekening' => $bank->id, $what => $m->id]);
            $table->row([
                tanggal($m->tx_date, 'j M'), Cell::bold($m->description, $note), Table::show($m->amount),
                $m->record_id ? Cell::doc($m->number, Modules::documents()[$m->type]->color, route('documents.show', [$m->type, $m->record_id])) : 'Belum ada', $m->record_id ? Table::show($m->amount) : null,
                $m->record_id ? Cell::stamp('Cocok') : ($m->account || ! $guess ? Cell::stamp('Perlu dicatat', href: $link('catat')) : Cell::stamp('Pilih pasangan', href: $link('pasangkan'))),
            ]);
        }
        $gap = $open->sum('amount');
        $find = fn (string $key) => $open->firstWhere('id', $request->integer($key));

        return view('pages.finance.reconciliation', [
            'bank' => $bank, 'rows' => $rows, 'open' => $open->count(), 'table' => $table,
            'noting' => $find('catat'), 'pairing' => $pairing = $find('pasangkan'), 'choices' => $pairing ? array_slice($this->matcher->candidates($pairing), 0, 50) : [],
            'accounts' => $this->ledger->accounts()->filter(fn ($a) => in_array($a->type, ['revenue', 'expense'], true))->mapWithKeys(fn ($a, $code) => [$code => "$code $a->name"])->all(),
            'figures' => [
                // shortcut: selisih hanya dari mutasi yang belum cocok, tambah catatan buku yang belum muncul di bank bila cek kosong mulai dipakai
                ['Saldo menurut bank', rupiah($bank->balance + $gap), null], ['Saldo menurut buku', rupiah($bank->balance), null],
                ['Selisih', rupiah($gap), $open->isEmpty() ? 'Semua sudah cocok' : 'Dari '.$open->count().' transaksi'],
            ],
        ]);
    }

    public function upload(Request $request, int $id): RedirectResponse
    {
        $bank = $this->bank($id);
        $request->validate(['berkas' => 'required|file|max:5120|extensions:csv,xlsx'], attributes: ['berkas' => 'berkas mutasi']);
        [$new, $matched] = $this->matcher->import($bank, $request->file('berkas'));

        return redirect()->route('reconciliation', ['rekening' => $id])->with('ok', $new ? "$new mutasi baru, $matched langsung cocok." : 'Semua mutasi di berkas ini sudah pernah diunggah.');
    }

    public function book(Request $request, int $id, int $mutation): RedirectResponse
    {
        $bank = $this->bank($id);
        $row = $this->mutation($id, $mutation);
        $input = $request->validate(['akun' => ['required', Rule::exists('accounts', 'code')->whereIn('type', ['revenue', 'expense'])->where('company_id', session('company_id'))], 'keterangan' => 'required|string|max:200']);
        $this->matcher->book($row, $bank, $input['akun'], $input['keterangan']);

        return redirect()->route('reconciliation', ['rekening' => $id])->with('ok', "$row->description sudah dijurnal.");
    }

    public function pair(Request $request, int $id, int $mutation): RedirectResponse
    {
        $bank = $this->bank($id);
        $row = $this->mutation($id, $mutation);
        $done = $this->matcher->pair($row, $bank, $request->validate(['pasangan' => 'required|string'])['pasangan']);

        return redirect()->route('reconciliation', ['rekening' => $id])->with('ok', $done ? "$row->description sudah dipasangkan." : 'Pembayarannya dibuat dan menunggu persetujuan. Pasangkan lagi setelah disetujui.');
    }

    public function finish(int $id): RedirectResponse
    {
        $bank = $this->bank($id);
        if ($left = Reconciliation::unmatched()[$id] ?? 0) {
            return back()->withErrors(['aturan' => "$left mutasi belum punya pasangan. Catat atau pasangkan dulu."]);
        }
        $last = DB::table('bank_mutations')->where('bank_id', $id)->max('tx_date') ?? today()->toDateString();
        DB::update("update entries set data = data || jsonb_build_object('terakhir_dicocokkan', greatest(data->>'terakhir_dicocokkan', ?::text)) where id = ?", [$last, $id]);

        return redirect()->route('cash')->with('ok', "$bank->name sudah cocok sampai ".tanggal($last, 'j F Y').'.');
    }

    /** Mencocokkan berarti membuat jurnal, jadi butuh hak yang sama. */
    private function bank(int $id): object
    {
        Gate::authorize('jurnal-umum.create');

        return $this->ledger->banks(today()->toDateString())->firstWhere('id', $id) ?? abort(404);
    }

    private function mutation(int $bank, int $id): object
    {
        return DB::table('bank_mutations')->where(['id' => $id, 'bank_id' => $bank])->first() ?? abort(404);
    }
}
