<?php

namespace App\Http\Controllers\Finance;

use App\Documents\Writer;
use App\Finance\OpenBills;
use App\Http\Controllers\Controller;
use App\Notifications\PaymentReminder;
use App\Support\Cell;
use App\Support\Modules;
use App\Support\Period;
use App\Support\Spreadsheet;
use App\Support\Table;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/** Hutang ke pemasok dan piutang dari pelanggan. Dua halaman yang bentuknya sama. */
class BillController extends Controller
{
    private const KINDS = [
        'hutang' => ['type' => 'tagihan-pemasok', 'title' => 'Hutang', 'about' => 'Tagihan pemasok yang belum dibayar', 'who' => 'pemasok', 'one' => 'tagihan', 'others' => 'Pemasok lain', 'average' => 'Rata-rata bayar'],
        'piutang' => ['type' => 'faktur', 'title' => 'Piutang', 'about' => 'Faktur yang belum dilunasi pelanggan', 'who' => 'pelanggan', 'one' => 'faktur', 'others' => 'Pelanggan lain', 'average' => 'Rata-rata dibayar'],
    ];

    public function index(Request $request, string $kind): View
    {
        $kind = $this->kind($kind);
        $bills = new OpenBills($kind->type);
        $tab = in_array($request->query('tab'), ['semua', 'jadwal'], true) ? $request->query('tab') : 'umur';
        $late = $bills->late();
        $old = $bills->late(90);
        $soon = $bills->dueWithin(7);
        $average = $bills->averageDays();
        $count = fn ($rows, string $note = '') => $rows->count()." $kind->one$note";

        return view('pages.finance.bills', [
            'kind' => $kind, 'tab' => $tab, 'table' => $this->{$tab}($kind, $bills), 'bills' => $bills,
            'banks' => DB::table('entries')->where(['type' => 'rekening', 'is_active' => true])->orderBy('id')->pluck('name', 'name')->all(),
            'customers' => $kind->type === 'faktur' ? $this->reminders($late) : collect(),
            'figures' => [
                ["Total $kind->slug", rupiah($bills->total()), $count($bills->rows, ' dari '.$bills->rows->unique('party')->count()." $kind->who")],
                ['Lewat jatuh tempo', rupiah($late->sum('rest')), $count($late)],
                $kind->type === 'faktur' ? ['Di atas 90 hari', rupiah($old->sum('rest')), $count($old, $old->isNotEmpty() ? ', perlu ditinjau' : '')] : ['Jatuh tempo 7 hari ke depan', rupiah($soon->sum('rest')), $count($soon)],
                [$kind->average, $average === null ? '-' : "$average hari", 'Tempo rata-rata 30 hari'],
            ],
        ]);
    }

    public function export(string $kind): Response
    {
        $kind = $this->kind($kind);

        return Spreadsheet::download($kind->title, $this->semua($kind, new OpenBills($kind->type))->export());
    }

    /** Satu pembayaran untuk tiap pemasok. Persetujuannya mengikuti alur pembayaran. */
    public function pay(Request $request, Writer $writer): RedirectResponse
    {
        Gate::authorize('pembayaran.create');
        $input = $request->validate(['tagihan' => 'required|array|min:1|max:100', 'tagihan.*' => 'integer', 'rekening' => 'required|string', 'tanggal_bayar' => 'required|date_format:Y-m-d|before_or_equal:today'], ['tagihan.required' => 'Pilih minimal satu tagihan.'], ['tanggal_bayar' => 'tanggal bayar']);
        abort_unless(DB::table('entries')->where(['type' => 'rekening', 'is_active' => true, 'name' => $input['rekening']])->exists(), 422);
        $doc = Modules::documents()['pembayaran'];
        $groups = (new OpenBills('tagihan-pemasok'))->rows->whereIn('id', array_map(intval(...), $input['tagihan']))->groupBy('party');
        DB::transaction(function () use ($groups, $writer, $doc, $input) {
            foreach ($groups as $vendor => $bills) {
                $writer->save($doc, [
                    'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'doc_date' => $input['tanggal_bayar'], 'party' => $vendor, 'amount' => $bills->sum('rest'),
                    'data' => json_encode(['pemasok' => $vendor, 'rekening' => $input['rekening'], 'tanggal_bayar' => $input['tanggal_bayar'], 'cara_bayar' => 'Transfer bank', 'tagihan' => $bills->count()], JSON_UNESCAPED_UNICODE),
                ], $bills->map(fn ($b) => ['data' => json_encode(['tagihan' => $b->number, 'jatuh_tempo' => $b->due, 'sisa_tagihan' => $b->rest, 'dibayar' => $b->rest])])->values()->all(), submit: true);
            }
        });

        return redirect()->route('documents.index', 'pembayaran')->with('ok', $groups->count().' pembayaran untuk '.$groups->flatten(1)->count().' tagihan dibuat dan diajukan.');
    }

    public function remind(Request $request): RedirectResponse
    {
        Gate::authorize('uang-masuk.create');
        $chosen = $request->validate(['pelanggan' => 'required|array|min:1', 'pelanggan.*' => 'string'], ['pelanggan.required' => 'Pilih minimal satu pelanggan.'])['pelanggan'];
        $targets = $this->reminders((new OpenBills('faktur'))->late())->whereIn('name', $chosen)->whereNotNull('email');
        foreach ($targets as $customer) {
            Notification::route('mail', $customer->email)->notify(new PaymentReminder((string) session('company'), $customer->name, $customer->bills->all()));
        }

        return back()->with('ok', 'Pengingat dikirim ke '.$targets->count().' pelanggan.');
    }

    private function kind(string $kind): object
    {
        Gate::authorize('keuangan.view');

        return (object) (self::KINDS[$kind] + ['slug' => $kind]);
    }

    /** Pelanggan yang fakturnya lewat tempo beserta emailnya. */
    private function reminders($late)
    {
        $emails = DB::table('partners')->where('is_customer', true)->whereIn('name', $late->pluck('party'))->selectRaw("name, data->>'email' as email")->pluck('email', 'name');

        return $late->groupBy('party')->map(fn ($bills, $name) => (object) ['name' => $name, 'email' => $emails[$name] ?? null ?: null, 'bills' => $bills, 'total' => $bills->sum('rest')])->sortByDesc('total')->values();
    }

    private function umur(object $kind, OpenBills $bills): Table
    {
        $table = new Table([ucfirst($kind->who) => 0, 'Belum jatuh tempo>' => 150, '1 sampai 30 hari>' => 130, '31 sampai 60 hari>' => 130, '61 sampai 90 hari>' => 130, 'Di atas 90 hari>' => 120, 'Total>' => 140]);
        foreach ($bills->aging(5, $kind->others) as $name => $group) {
            $table->row([Cell::bold((string) $name, "$group[count] $kind->one"), ...array_map(fn ($v, $i) => $i && $v > 0 ? Cell::red($v) : $v, $group['buckets'], array_keys($group['buckets'])), Cell::bold($group['total'])], $name === $kind->others ? null : route('bills', [$kind->slug, 'tab' => 'semua', 'q' => $name]));
        }

        return $table->total(['Total', ...OpenBills::buckets($bills->rows), $bills->total()]);
    }

    private function semua(object $kind, OpenBills $bills): Table
    {
        $q = mb_strtolower(trim((string) request()->query('q')));
        $doc = Modules::documents()[$kind->type];
        $table = new Table([ucfirst($kind->one) => 220, ucfirst($kind->who) => 0, 'Tanggal' => 120, 'Jatuh tempo' => 120, 'Sisa>' => 150, 'Status' => 150]);
        foreach ($bills->rows->filter(fn ($b) => $q === '' || str_contains(mb_strtolower("$b->party $b->number"), $q)) as $b) {
            $table->row([Cell::doc($b->number, $doc->color), Cell::bold($b->party), tanggal($b->doc_date), tanggal($b->due), $b->rest, Cell::stamp($b->late ? "Lewat $b->late hari" : 'Belum jatuh tempo', $b->late ? 'rejected' : 'draft')], route('documents.show', [$kind->type, $b->id]));
        }

        return $table;
    }

    /** Jumlah yang jatuh tempo per pekan, supaya kebutuhan uangnya terlihat. */
    private function jadwal(object $kind, OpenBills $bills): Table
    {
        $today = Period::today();
        $table = new Table(['Pekan' => 0, ucfirst($kind->one).'>' => 140, 'Nilai>' => 180, 'Jumlah berjalan>' => 180]);
        $sum = 0.0;
        $groups = $bills->rows->sortBy('due')->groupBy(fn ($b) => $b->late ? '' : Carbon::parse($b->due ?? $today)->startOfWeek()->toDateString());
        foreach ($groups as $week => $rows) {
            $start = $week === '' ? null : Carbon::parse($week);
            $sum += $rows->sum('rest');
            $table->row([$start ? Cell::bold($start->isSameWeek($today) ? 'Pekan ini' : $start->translatedFormat('j M').' sampai '.$start->copy()->addDays(6)->translatedFormat('j M Y'), $rows->pluck('party')->unique()->take(3)->implode(', ')) : Cell::red('Lewat jatuh tempo'), (string) $rows->count(), Cell::bold($rows->sum('rest')), $sum]);
        }

        return $table->total(['Total', (string) $bills->rows->count(), $bills->total(), null]);
    }
}
