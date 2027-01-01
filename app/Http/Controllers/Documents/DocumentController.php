<?php

namespace App\Http\Controllers\Documents;

use App\Documents\Approvals;
use App\Documents\ChangeLog;
use App\Documents\DocumentFilter;
use App\Documents\DocumentType;
use App\Documents\Writer;
use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman semua jenis dokumen. Yang berbeda per jenis ada di Handler masing-masing. */
class DocumentController extends Controller
{
    /** aksi => [status baru, hak akses, pesan] */
    private const ACTIONS = [
        'ajukan' => ['submitted', 'create', 'diajukan'],
        'revisi' => ['draft', 'approve', 'dikembalikan untuk direvisi'],
        'setujui' => ['approved', 'approve', 'disetujui'],
        'tolak' => ['rejected', 'approve', 'ditolak'],
        'posting' => ['posted', 'approve', 'diposting'],
        'selesaikan' => ['posted', 'create', 'diselesaikan'],
        'batalkan' => ['void', 'void', 'dibatalkan'],
    ];

    public function __construct(private readonly Writer $writer, private readonly Approvals $approvals) {}

    public function index(Request $request, string $type): View|RedirectResponse
    {
        $doc = $this->doc($type, 'view');
        if ($page = $doc->config['page'] ?? $doc->config['index'] ?? null) {
            return redirect($page);
        }
        [$query, $months, $month] = $this->filtered($request, $doc);
        $counts = DocumentFilter::counts((clone $query), $doc);
        $tab = (string) $request->query('tab');
        if (isset($doc->tabs[$tab])) {
            DocumentFilter::apply($query, $doc, $doc->tabs[$tab]);
        }
        $rows = $this->select($query, $doc)->orderByDesc('d.doc_date')->orderByDesc('d.id')->paginate(8)->withQueryString()->through(fn ($row) => $this->values($doc, $row));

        return view('pages.documents.index', compact('doc', 'rows', 'counts', 'months', 'month', 'tab'));
    }

    /** Isi daftar yang sedang disaring, sebagai berkas CSV yang langsung terbuka di Excel. */
    public function export(Request $request, string $type): StreamedResponse
    {
        $doc = $this->doc($type, 'view');
        [$query] = $this->filtered($request, $doc);
        if ($rule = $doc->tabs[(string) $request->query('tab')] ?? null) {
            DocumentFilter::apply($query, $doc, $rule);
        }

        return response()->streamDownload(function () use ($doc, $query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // supaya Excel membaca huruf dengan benar
            fputcsv($out, array_map(fn ($c) => $c->label, $doc->list), ';', '"', '');
            foreach ($this->select($query, $doc)->orderBy('d.id')->lazy() as $row) {
                $values = $this->values($doc, $row);
                // Tanda petik di depan mencegah isi yang diawali = dijalankan sebagai rumus.
                fputcsv($out, array_map(fn ($c) => preg_replace('/^[=+@]/', "'$0", $c->text($values).($c->sub && ($values[$c->sub] ?? null) ? ', '.$values[$c->sub] : '')), $doc->list), ';', '"', '');
            }
            fclose($out);
        }, "$doc->title.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request, string $type): View|RedirectResponse
    {
        $doc = $this->doc($type, 'create');

        return $doc->handler()->create($doc, $request->string('dari')->value());
    }

    public function edit(string $type, int $id): View
    {
        $doc = $this->doc($type, 'create');

        return $doc->handler()->edit($doc, $this->findOrFail($doc, $id, 'draft'));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        return $this->save($request, $this->doc($type, 'create'), null);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $doc = $this->doc($type, 'create');

        return $this->save($request, $doc, $this->findOrFail($doc, $id, 'draft'));
    }

    public function show(Request $request, string $type, int $id): View|RedirectResponse
    {
        $doc = $this->doc($type, 'view');
        if (isset($doc->config['page'])) {
            return redirect("{$doc->config['page']}/$id");
        }
        $tab = $request->query('tab');
        $row = $this->detail($doc, $id);

        return view('pages.documents.show', $row + [
            'tab' => in_array($tab, ['lampiran', 'riwayat'], true) ? $tab : 'rincian',
            'chain' => $doc->handler()->chain($doc, $row['row']),
            'steps' => $this->approvals->panel($doc, $row['row']),
            'problem' => $row['row']->status === 'submitted' ? $this->approvals->problem($doc, $row['row'], $request->user()) : null,
            'changes' => $tab === 'riwayat' ? ChangeLog::rows($doc->table, $id, $doc->known, $doc->labels) : [],
            'files' => $tab === 'lampiran' ? DB::table('attachments as a')->join('users as u', 'u.id', 'a.created_by')->where(['a.table_name' => $doc->table, 'a.row_id' => $id])->orderBy('a.id')->get(['a.*', 'u.name as author']) : [],
        ]);
    }

    public function print(string $type, int $id): View
    {
        return view('pages.documents.print', $this->detail($this->doc($type, 'view'), $id) + ['company' => DB::table('companies')->first(), 'branch' => DB::table('branches')->find(session('branch_id'))]);
    }

    public function transition(Request $request, string $type, int $id, string $action): RedirectResponse
    {
        [$status, $ability, $message] = self::ACTIONS[$action];
        $doc = $this->doc($type, $ability);
        abort_if($action === 'selesaikan' && ! $doc->isRecord && $doc->flow !== 'send', 404);
        $row = $this->findOrFail($doc, $id);
        if (in_array($action, ['setujui', 'tolak', 'revisi'], true) && ($problem = $this->approvals->problem($doc, $row, $request->user()))) {
            return back()->withErrors(['aturan' => $problem]);
        }
        $data = ['status' => $status] + ($doc->isRecord ? ['stage' => null] : []);
        if ($action === 'batalkan') {
            $data += ['void_date' => max(today()->toDateString(), $row->doc_date)]
                + $request->validate(['void_reason' => 'required|string|max:500'], attributes: ['void_reason' => 'alasan pembatalan']);
        }
        unset($data['status']);
        $next = DB::transaction(function () use ($doc, $id, $action, $status, $data) {
            if ($action === 'ajukan') {
                $this->writer->submit($doc, $id);

                return null;
            }
            if ($action === 'setujui' && ($next = $this->approvals->approve($doc, $id))) {
                return $next;
            }
            // Penyesuaian yang disetujui langsung mengubah stok.
            $this->writer->move($doc, $id, $action === 'setujui' && ($doc->config['posts'] ?? false) ? ['approved', 'posted'] : [$status], $data);

            return null;
        });
        if ($action === 'setujui' && $next) {
            $message = "Anda setujui. Berikutnya menunggu $next";
        }

        return redirect()->route('documents.show', [$type, $id])->with('ok', ucfirst($doc->one)." $message.");
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $doc = $this->doc($type, 'create');
        $this->findOrFail($doc, $id, 'draft');
        DB::table($doc->table)->where('id', $id)->delete();

        return redirect()->route('documents.index', $type)->with('ok', 'Draf dihapus.');
    }

    private function doc(string $type, string $ability): DocumentType
    {
        $doc = Modules::documents()[$type];
        Gate::authorize($doc->ability($ability));

        return $doc;
    }

    private function query(DocumentType $doc): Builder
    {
        return DB::table("$doc->table as d")->where('d.branch_id', session('branch_id'))
            ->when($doc->isRecord, fn ($q) => $q->where('d.type', $doc->type));
    }

    /**
     * Daftar sesudah pencarian dan pilihan bulan. Bawaannya bulan terakhir yang punya dokumen.
     *
     * @return array{0: Builder, 1: array<string, string>, 2: string}
     */
    private function filtered(Request $request, DocumentType $doc): array
    {
        $months = $this->query($doc)->selectRaw("distinct to_char(d.doc_date, 'YYYY-MM') as m")->orderByDesc('m')->limit(24)->pluck('m')
            ->mapWithKeys(fn ($m) => [$m => tanggal("$m-01", 'F Y')])->all();
        $q = $request->string('q')->trim()->value();
        $month = (string) $request->query('bulan', $q ? 'semua' : (string) array_key_first($months));
        $query = $this->query($doc)->when(isset($months[$month]), fn ($w) => $w->whereBetween('d.doc_date', ["$month-01", today()->parse("$month-01")->endOfMonth()->toDateString()]));
        if ($q) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('d.number', 'ilike', $like)->orWhereRaw("{$doc->sqlParty()} ilike ?", [$like]));
        }

        return [$query, $months, isset($months[$month]) ? $month : 'semua'];
    }

    private function select(Builder $query, DocumentType $doc): Builder
    {
        return $query->selectRaw("d.*, {$doc->sqlStatus()} as state, {$doc->sqlParty()} as party_name, {$doc->sqlTotal()} as amount".$doc->sqlComputed());
    }

    /** Isi satu dokumen sebagai isian => nilai, siap dibaca Column dan Field. */
    private function values(DocumentType $doc, object $row): array
    {
        $values = array_filter((array) $row, fn ($v) => $v !== null) + json_decode($row->data, true);
        if ($date = $doc->config['date'] ?? null) {
            $values[$date] ??= $row->doc_date;
        }

        return ['status' => $row->stage ?? $doc->overdue($row->state, $values) ?? $doc->labels[$row->state], 'state' => $row->state] + $values;
    }

    /** @return array{doc: DocumentType, row: object, values: array, lines: array, totals: array} */
    private function detail(DocumentType $doc, int $id): array
    {
        $row = $this->select($this->query($doc)->where('d.id', $id), $doc)->first() ?? abort(404);
        $row->author = DB::table('users')->where('id', $row->created_by)->value('name');
        $values = $this->values($doc, $row);
        $lines = $doc->handler()->lines($doc, $id);

        return compact('doc', 'row', 'values', 'lines') + ['totals' => $doc->totals($values, $lines)];
    }

    private function findOrFail(DocumentType $doc, int $id, ?string $status = null): object
    {
        $row = $this->query($doc)->where('d.id', $id)->first() ?? abort(404);
        if ($status && $row->status !== $status) {
            throw ValidationException::withMessages(['aturan' => 'Status dokumen sudah berubah, jadi langkah ini tidak bisa dilakukan lagi.']);
        }

        return $row;
    }

    private function save(Request $request, DocumentType $doc, ?object $row): RedirectResponse
    {
        $submit = $request->input('aksi') === 'ajukan';
        if ($submit) {
            Gate::authorize($doc->submitAbility());
        }
        [$header, $lines] = $doc->handler()->validated($request, $doc, $row);
        $id = $this->writer->save($doc, $header, $lines, $row?->id, $submit);
        $done = $submit ? ['approval' => 'diajukan', 'send' => 'dikirim', 'posting' => 'diposting', 'direct' => 'disimpan'][$doc->flow] : 'disimpan sebagai draf';

        return redirect()->route('documents.show', [$doc->type, $id])->with('ok', ucfirst($doc->one)." $done.");
    }
}
