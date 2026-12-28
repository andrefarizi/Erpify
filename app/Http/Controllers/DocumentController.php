<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Melayani semua jenis dokumen di config/documents.php. Nomor, stok, dan jurnal dibuat oleh database. */
class DocumentController extends Controller
{
    /** aksi => [status baru, hak akses, pesan] */
    private const ACTIONS = [
        'ajukan' => ['submitted', 'create', 'diajukan'],
        'revisi' => ['draft', 'approve', 'dikembalikan untuk direvisi'],
        'setujui' => ['approved', 'approve', 'disetujui'],
        'tolak' => ['rejected', 'approve', 'ditolak'],
        'posting' => ['posted', 'approve', 'diposting'],
        'batalkan' => ['void', 'void', 'dibatalkan'],
    ];

    public function index(Request $request, string $type): View
    {
        $doc = $this->doc($type, 'view');
        $query = DB::table("$doc->table as d")->where('d.branch_id', session('branch_id'));
        $counts = (clone $query)->groupBy('status')->selectRaw('status, count(*) as n')->pluck('n', 'status');

        if (isset($doc->status[$request->query('status')])) {
            $query->where('d.status', $request->query('status'));
        }
        if ($q = $request->string('q')->trim()->value()) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('d.number', 'ilike', $like)->orWhereRaw("$doc->party ilike ?", [$like]));
        }
        $rows = $query->selectRaw("d.id, d.number, d.doc_date, d.status, $doc->party as party, $doc->total as total")
            ->orderByDesc('d.id')->paginate(10)->withQueryString();

        return view('documents.index', compact('doc', 'type', 'rows', 'counts'));
    }

    public function create(Request $request, string $type): View|RedirectResponse
    {
        $doc = $this->doc($type, 'create');
        $from = $request->integer('dari');
        if ($type === 'penerimaan' && ! $from) {
            $orders = DB::table('purchase_orders as d')->where(['d.branch_id' => session('branch_id'), 'd.status' => 'approved'])
                ->selectRaw('d.id, d.number, d.doc_date, (select name from partners where id = d.vendor_id) as party')
                ->orderBy('d.id')->get()->filter(fn ($o) => $this->remaining($type, $o->id)->isNotEmpty());

            return view('documents.pick', compact('doc', 'type', 'orders'));
        }
        $lines = collect();
        if ($from && in_array($type, ['pesanan', 'penerimaan'], true)) {
            $this->findOrFail($type === 'pesanan' ? 'purchase_requisitions' : 'purchase_orders', $from, 'approved');
            $lines = $this->remaining($type, $from);
            if ($lines->isEmpty()) {
                return back()->withErrors(['aturan' => 'Semua barang di dokumen ini sudah diproses.']);
            }
        }

        return $this->form($doc, $type, null, $lines, $from);
    }

    public function edit(string $type, int $id): View
    {
        $doc = $this->doc($type, 'create');
        $row = $this->findOrFail($doc->table, $id, 'draft');

        return $this->form($doc, $type, $row, $this->lines($type, $id), $row->po_id ?? null);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $doc = $this->doc($type, 'create');
        [$header, $lines] = $this->validated($request, $doc, $type);

        return $this->save($request, $doc, $type, function () use ($doc, $header, $lines) {
            $id = DB::table($doc->table)->insertGetId($header + ['branch_id' => session('branch_id')]);
            DB::table($doc->lines)->insert(array_map(fn ($l) => $l + ['doc_id' => $id], $lines));

            return $id;
        });
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $doc = $this->doc($type, 'create');
        $row = $this->findOrFail($doc->table, $id, 'draft');
        $request->merge(['po_id' => $row->po_id ?? null]);
        [$header, $lines] = $this->validated($request, $doc, $type);

        return $this->save($request, $doc, $type, function () use ($doc, $id, $header, $lines) {
            DB::table($doc->table)->where('id', $id)->update($header);
            DB::table($doc->lines)->where('doc_id', $id)->delete();
            DB::table($doc->lines)->insert(array_map(fn ($l) => $l + ['doc_id' => $id], $lines));

            return $id;
        });
    }

    public function show(string $type, int $id): View
    {
        $doc = $this->doc($type, 'view');
        $row = DB::table("$doc->table as d")->where(['d.id' => $id, 'd.branch_id' => session('branch_id')])
            ->selectRaw("d.*, $doc->party as party, $doc->total as total, (select name from users where id = d.created_by) as author")->first() ?? abort(404);
        $history = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')
            ->where(['a.table_name' => $doc->table, 'a.row_id' => $id])
            ->where(fn ($q) => $q->where('a.action', 'INSERT')->orWhereRaw("a.old_data->>'status' <> a.new_data->>'status'"))
            ->orderBy('a.id')->selectRaw("a.created_at, u.name, a.new_data->>'status' as status")->get();
        $next = ['permintaan' => 'pesanan', 'pesanan' => 'penerimaan'][$type] ?? null;
        if ($next && ($row->status !== 'approved' || $this->remaining($next, $id)->isEmpty())) {
            $next = null;
        }

        return view('documents.show', compact('doc', 'type', 'row', 'history', 'next') + [
            'lines' => $this->lines($type, $id), 'chain' => $this->chain($type, $row),
        ]);
    }

    public function transition(Request $request, string $type, int $id, string $action): RedirectResponse
    {
        [$status, $ability, $message] = self::ACTIONS[$action];
        $doc = $this->doc($type, $ability);
        $row = $this->findOrFail($doc->table, $id);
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
        $this->findOrFail($doc->table, $id, 'draft');
        DB::table($doc->table)->where('id', $id)->delete();

        return redirect()->route('documents.index', $type)->with('ok', 'Draf dihapus.');
    }

    private function doc(string $type, string $ability): object
    {
        $doc = (object) config("documents.$type");
        Gate::authorize("$doc->table.$ability");

        return $doc;
    }

    private function findOrFail(string $table, int $id, ?string $status = null): object
    {
        $row = DB::table($table)->where(['id' => $id, 'branch_id' => session('branch_id')])->first() ?? abort(404);
        if ($status && $row->status !== $status) {
            throw ValidationException::withMessages(['aturan' => 'Status dokumen sudah berubah, jadi langkah ini tidak bisa dilakukan lagi.']);
        }

        return $row;
    }

    private function save(Request $request, object $doc, string $type, callable $write): RedirectResponse
    {
        $submit = $request->input('aksi') === 'ajukan';
        $id = DB::transaction(function () use ($doc, $write, $submit) {
            $id = $write();
            if ($submit) {
                DB::table($doc->table)->where('id', $id)->update(['status' => $doc->flow === 'approval' ? 'submitted' : 'posted']);
            }

            return $id;
        });
        $done = $submit ? ($doc->flow === 'approval' ? 'diajukan' : 'diposting') : 'disimpan sebagai draf';

        return redirect()->route('documents.show', [$type, $id])->with('ok', ucfirst($doc->one)." $done.");
    }

    private function validated(Request $request, object $doc, string $type): array
    {
        if ($request->input('aksi') === 'ajukan' && $doc->flow === 'posting') {
            Gate::authorize("$doc->table.approve");
        }
        $rules = ['doc_date' => 'required|date_format:Y-m-d|after:2000-01-01|before_or_equal:today', 'lines' => 'required|array|min:1|max:200'];
        foreach ($doc->fields as $name => [, , $rule]) {
            $rules[$name] = $rule;
        }
        $max = 'numeric|max:99999999999';
        $line = [
            'product_id' => 'bail|required|integer|exists:products,id', 'unit_id' => 'bail|required|integer|exists:product_units,unit_id',
            'qty' => $type === 'penyesuaian' ? "required|$max|min:-99999999999|not_in:0" : "required|$max|gt:0",
            'unit_price' => "required|$max|min:0", 'value' => "nullable|$max|min:0", 'po_line_id' => 'bail|required|integer|exists:purchase_order_lines,id',
        ];
        $lines = (array) $request->input('lines', []);
        if ($type === 'penerimaan') {
            $rules['po_id'] = 'bail|required|integer|exists:purchase_orders,id';
            $lines = array_filter($lines, fn ($l) => (float) ($l['qty'] ?? 0) !== 0.0); // barang yang belum datang dilewati
        }
        $request->merge(['lines' => array_values($lines)]);
        foreach ($doc->line as $name) {
            $rules["lines.*.$name"] = $line[$name];
        }
        if ($type === 'pesanan') {
            $rules['lines.*.requisition_line_id'] = 'bail|nullable|integer|exists:purchase_requisition_lines,id';
        }
        $labels = ['doc_date' => 'tanggal', 'lines' => 'barang', 'lines.*.product_id' => 'barang', 'lines.*.unit_id' => 'satuan', 'lines.*.qty' => 'jumlah', 'lines.*.unit_price' => 'harga', 'lines.*.value' => 'nilai'];
        foreach ($doc->fields as $name => [$label]) {
            $labels[$name] = lcfirst($label);
        }
        $data = $request->validate($rules, attributes: $labels);

        $out = array_map(function ($l) use ($doc, $type) {
            $l = array_intersect_key($l, array_flip([...$doc->line, 'requisition_line_id'])) + array_fill_keys($doc->line, null);
            if ($type === 'pesanan') {
                $l += ['requisition_line_id' => null];
            }
            if ($type === 'penyesuaian') {
                $l['value'] = $l['qty'] > 0 ? ($l['value'] ?? throw ValidationException::withMessages(['lines' => 'Isi nilai total untuk barang yang bertambah.'])) : null;
            }

            return $l;
        }, $data['lines']);
        unset($data['lines']);

        return [$data, $out];
    }

    private function form(object $doc, string $type, ?object $row, Collection $lines, ?int $from): View
    {
        $units = DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->orderBy('pu.factor')
            ->get(['pu.product_id', 'u.id', 'u.code', 'pu.factor'])->groupBy('product_id');

        return view('documents.form', compact('doc', 'type', 'row', 'lines', 'from') + [
            // shortcut: semua produk dimuat ke halaman, ganti dengan pencarian saat produk lebih dari sekitar 2.000
            'products' => DB::table('products')->where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name'])->map(fn ($p) => (array) $p + ['units' => $units[$p->id] ?? []]),
            'options' => [
                'vendors' => fn () => DB::table('partners')->where('is_vendor', true)->orderBy('name')->pluck('name', 'id'),
                'warehouses' => fn () => DB::table('warehouses')->where('branch_id', session('branch_id'))->orderBy('name')->pluck('name', 'id'),
                'all_warehouses' => fn () => DB::table('warehouses')->orderBy('name')->pluck('name', 'id'),
                'accounts' => fn () => DB::table('accounts')->orderBy('code')->selectRaw("id, code || ' ' || name as name")->pluck('name', 'id'),
            ],
        ]);
    }

    private function lines(string $type, int $id): Collection
    {
        $doc = config("documents.$type");
        $query = DB::table("{$doc['lines']} as l")->where('l.doc_id', $id)->orderBy('l.id');
        if ($type === 'penerimaan') {
            return $query->join('purchase_order_lines as o', 'o.id', 'l.po_line_id')->join('products as p', 'p.id', 'o.product_id')->join('units as u', 'u.id', 'o.unit_id')
                ->get(['l.*', 'p.name', 'p.sku', 'u.code as unit', 'o.qty as ordered', 'o.unit_price']);
        }
        $query->join('products as p', 'p.id', 'l.product_id');

        return in_array('unit_id', $doc['line'], true)
            ? $query->join('units as u', 'u.id', 'l.unit_id')->get(['l.*', 'p.name', 'p.sku', 'u.code as unit'])
            : $query->leftJoin('product_units as pu', fn ($j) => $j->on('pu.product_id', 'p.id')->where('pu.factor', 1))->leftJoin('units as u', 'u.id', 'pu.unit_id')->get(['l.*', 'p.name', 'p.sku', 'u.code as unit']);
    }

    /** Baris dokumen asal yang belum diproses, sudah berbentuk baris dokumen baru. */
    private function remaining(string $type, int $from): Collection
    {
        [$source, $done] = $type === 'pesanan'
            ? ['purchase_requisition_lines', "select sum(x.qty) from purchase_order_lines x join purchase_orders h on h.id = x.doc_id where x.requisition_line_id = l.id and h.status not in ('void', 'rejected')"]
            : ['purchase_order_lines', "select sum(x.qty) from goods_receipt_lines x join goods_receipts h on h.id = x.doc_id where x.po_line_id = l.id and h.status = 'posted'"];

        return DB::table("$source as l")->join('products as p', 'p.id', 'l.product_id')->join('units as u', 'u.id', 'l.unit_id')
            ->where('l.doc_id', $from)->orderBy('l.id')
            ->selectRaw("l.id, l.product_id, l.unit_id, l.qty as ordered, l.qty - coalesce(($done), 0) as qty, p.name, p.sku, u.code as unit")
            ->get()->filter(fn ($l) => $l->qty > 0)
            ->each(function ($l) use ($type) {
                $l->{$type === 'pesanan' ? 'requisition_line_id' : 'po_line_id'} = $l->id;
            })->values();
    }

    /** Perjalanan dokumen pembelian: permintaan, pesanan, penerimaan. */
    private function chain(string $type, object $row): array
    {
        if (! in_array($type, ['permintaan', 'pesanan', 'penerimaan'], true)) {
            return [];
        }
        $orders = match ($type) {
            'permintaan' => DB::table('purchase_order_lines as o')->join('purchase_requisition_lines as r', 'r.id', 'o.requisition_line_id')->where('r.doc_id', $row->id)->distinct()->pluck('o.doc_id'),
            'pesanan' => collect([$row->id]),
            'penerimaan' => collect([$row->po_id]),
        };
        $requests = $type === 'permintaan' ? [$row->id]
            : DB::table('purchase_requisition_lines as r')->join('purchase_order_lines as o', 'o.requisition_line_id', 'r.id')->whereIn('o.doc_id', $orders)->distinct()->pluck('r.doc_id');
        $get = fn (string $table, string $column, $ids) => DB::table($table)->whereIn($column, $ids)->where('status', '<>', 'void')->orderBy('id')->get(['id', 'number', 'status']);

        return [
            'permintaan' => $get('purchase_requisitions', 'id', $requests),
            'pesanan' => $get('purchase_orders', 'id', $orders),
            'penerimaan' => $get('goods_receipts', 'po_id', $orders),
        ];
    }
}
