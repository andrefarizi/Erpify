<?php

namespace App\Http\Controllers\Documents;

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

    public function index(Request $request, string $type): View
    {
        $doc = $this->doc($type, 'view');
        $query = $this->query($doc);
        $counts = (clone $query)->groupBy('d.status')->selectRaw('d.status, count(*) as n')->pluck('n', 'status');

        if (isset($doc->labels[$request->query('status')])) {
            $query->where('d.status', $request->query('status'));
        }
        if ($q = $request->string('q')->trim()->value()) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('d.number', 'ilike', $like)->orWhereRaw("{$doc->sqlParty()} ilike ?", [$like]));
        }
        $rows = $query->selectRaw("d.id, d.number, d.doc_date, d.status, {$doc->sqlParty()} as party, {$doc->sqlTotal()} as total".($doc->isRecord ? ', d.data' : ''))
            ->orderByDesc('d.id')->paginate(10)->withQueryString();

        return view('pages.documents.index', compact('doc', 'rows', 'counts'));
    }

    public function create(Request $request, string $type): View|RedirectResponse
    {
        $doc = $this->doc($type, 'create');

        return $doc->handler()->create($doc, $request->integer('dari'));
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

    public function show(string $type, int $id): View
    {
        $doc = $this->doc($type, 'view');
        $row = $this->query($doc)->where('d.id', $id)
            ->selectRaw("d.*, {$doc->sqlParty()} as party, {$doc->sqlTotal()} as total, (select name from users where id = d.created_by) as author")->first() ?? abort(404);
        $history = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')
            ->where(['a.table_name' => $doc->table, 'a.row_id' => $id])
            ->where(fn ($q) => $q->where('a.action', 'INSERT')->orWhereRaw("a.old_data->>'status' <> a.new_data->>'status'"))
            ->orderBy('a.id')->selectRaw("a.created_at, u.name, a.new_data->>'status' as status")->get();

        return view('pages.documents.show', compact('doc', 'row', 'history') + $doc->handler()->detail($doc, $row) + [
            'next' => $doc->next && $doc->handler()->hasNext($doc, $row) ? $doc->next : null,
            'chain' => $doc->handler()->chain($doc, $row),
        ]);
    }

    public function transition(Request $request, string $type, int $id, string $action): RedirectResponse
    {
        [$status, $ability, $message] = self::ACTIONS[$action];
        $doc = $this->doc($type, $ability);
        abort_if($action === 'selesaikan' && ! $doc->isRecord, 404);
        $row = $this->findOrFail($doc, $id);
        if (in_array($action, ['setujui', 'tolak'], true) && $row->created_by === $request->user()->id) {
            return back()->withErrors(['aturan' => 'Dokumen buatan sendiri harus diputuskan oleh orang lain.']);
        }
        $data = ['status' => $status];
        if ($action === 'batalkan') {
            $data += ['void_date' => max(today()->toDateString(), $row->doc_date)]
                + $request->validate(['void_reason' => 'required|string|max:500'], attributes: ['void_reason' => 'alasan pembatalan']);
        }
        DB::transaction(fn () => DB::table($doc->table)->where('id', $id)->update($data));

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
        $id = app(Writer::class)->save($doc, $header, $lines, $row?->id, $submit);
        $done = $submit ? ['approval' => 'diajukan', 'posting' => 'diposting', 'direct' => 'disimpan'][$doc->flow] : 'disimpan sebagai draf';

        return redirect()->route('documents.show', [$doc->type, $id])->with('ok', ucfirst($doc->one)." $done.");
    }
}
