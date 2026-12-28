<?php

namespace App\Documents;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Dokumen pembelian dan gudang yang mengubah stok atau jurnal. Aturannya dijaga database/schema. */
final class StockHandler implements Handler
{
    /** Dokumen yang barisnya diambil dari dokumen lain: jenis => tabel asal */
    private const SOURCES = ['pesanan' => 'purchase_requisitions', 'penerimaan' => 'purchase_orders'];

    public function create(DocumentType $doc, int $from): View|RedirectResponse
    {
        if ($doc->type === 'penerimaan' && ! $from) {
            $orders = DB::table('purchase_orders as d')->where(['d.branch_id' => session('branch_id'), 'd.status' => 'approved'])
                ->selectRaw('d.id, d.number, d.doc_date, (select name from partners where id = d.vendor_id) as party')
                ->orderBy('d.id')->get()->filter(fn ($o) => $this->remaining('penerimaan', $o->id)->isNotEmpty());

            return view('pages.documents.pick', compact('doc', 'orders'));
        }
        $lines = collect();
        if ($from && isset(self::SOURCES[$doc->type])) {
            DB::table(self::SOURCES[$doc->type])->where(['id' => $from, 'branch_id' => session('branch_id'), 'status' => 'approved'])->exists() || abort(404);
            $lines = $this->remaining($doc->type, $from);
            if ($lines->isEmpty()) {
                return back()->withErrors(['aturan' => 'Semua barang di dokumen ini sudah diproses.']);
            }
        }

        return $this->form($doc, null, $lines, $from);
    }

    public function edit(DocumentType $doc, object $row): View
    {
        return $this->form($doc, $row, $this->lines($doc, $row->id), $row->po_id ?? null);
    }

    public function validated(Request $request, DocumentType $doc, ?object $row): array
    {
        $rules = ['doc_date' => 'required|date_format:Y-m-d|after:2000-01-01|before_or_equal:today', 'lines' => 'required|array|min:1|max:200'];
        $labels = ['doc_date' => 'tanggal', 'lines' => 'barang', 'lines.*.product_id' => 'barang', 'lines.*.unit_id' => 'satuan', 'lines.*.qty' => 'jumlah', 'lines.*.unit_price' => 'harga', 'lines.*.value' => 'nilai'];
        foreach ($doc->fields as $name => $field) {
            $rules[$name] = [...$field->rules(), ...($name === 'to_warehouse_id' ? ['different:warehouse_id'] : [])];
            $labels[$name] = lcfirst($field->label);
        }
        $max = 'numeric|max:99999999999';
        $line = [
            'product_id' => 'bail|required|integer|exists:products,id', 'unit_id' => 'bail|required|integer|exists:product_units,unit_id',
            'qty' => $doc->type === 'penyesuaian' ? "required|$max|min:-99999999999|not_in:0" : "required|$max|gt:0",
            'unit_price' => "required|$max|min:0", 'value' => "nullable|$max|min:0", 'po_line_id' => 'bail|required|integer|exists:purchase_order_lines,id',
        ];
        $lines = array_filter((array) $request->input('lines', []), is_array(...));
        if ($doc->type === 'penerimaan') {
            if ($row) {
                $request->merge(['po_id' => $row->po_id]);
            }
            $rules['po_id'] = 'bail|required|integer|exists:purchase_orders,id';
            $lines = array_filter($lines, fn ($l) => (float) ($l['qty'] ?? 0) !== 0.0); // barang yang belum datang dilewati
        }
        $request->merge(['lines' => array_values($lines)]);
        foreach ($doc->config['line'] as $name) {
            $rules["lines.*.$name"] = $line[$name];
        }
        if ($doc->type === 'pesanan') {
            $rules['lines.*.requisition_line_id'] = 'bail|nullable|integer|exists:purchase_requisition_lines,id';
        }
        $data = $request->validate($rules, attributes: $labels);

        $empty = array_fill_keys([...$doc->config['line'], ...($doc->type === 'pesanan' ? ['requisition_line_id'] : [])], null);
        $out = array_map(function ($l) use ($doc, $empty) {
            $l = array_intersect_key($l, $empty) + $empty;
            if ($doc->type === 'penyesuaian') {
                $l['value'] = $l['qty'] > 0 ? ($l['value'] ?? throw ValidationException::withMessages(['lines' => 'Isi nilai total untuk barang yang bertambah.'])) : null;
            }

            return $l;
        }, $data['lines']);
        unset($data['lines']);

        return [$data, $out];
    }

    public function detail(DocumentType $doc, object $row): array
    {
        return ['lines' => $this->lines($doc, $row->id)];
    }

    /** Perjalanan dokumen pembelian: permintaan, pesanan, penerimaan. */
    public function chain(DocumentType $doc, object $row): array
    {
        if ($doc->module !== 'pembelian') {
            return [];
        }
        $orders = match ($doc->type) {
            'permintaan' => DB::table('purchase_order_lines as o')->join('purchase_requisition_lines as r', 'r.id', 'o.requisition_line_id')->where('r.doc_id', $row->id)->distinct()->pluck('o.doc_id'),
            'pesanan' => collect([$row->id]),
            'penerimaan' => collect([$row->po_id]),
        };
        $requests = $doc->type === 'permintaan' ? [$row->id]
            : DB::table('purchase_requisition_lines as r')->join('purchase_order_lines as o', 'o.requisition_line_id', 'r.id')->whereIn('o.doc_id', $orders)->distinct()->pluck('r.doc_id');
        $get = fn (string $table, string $column, $ids) => DB::table($table)->whereIn($column, $ids)->where('status', '<>', 'void')->orderBy('id')->get(['id', 'number', 'status']);

        return [
            'permintaan' => $get('purchase_requisitions', 'id', $requests),
            'pesanan' => $get('purchase_orders', 'id', $orders),
            'penerimaan' => $get('goods_receipts', 'po_id', $orders),
        ];
    }

    public function hasNext(DocumentType $doc, object $row): bool
    {
        return $row->status === 'approved' && $this->remaining($doc->next[0], $row->id)->isNotEmpty();
    }

    private function form(DocumentType $doc, ?object $row, Collection $lines, ?int $from): View
    {
        $units = DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->orderBy('pu.factor')
            ->get(['pu.product_id', 'u.id', 'u.code', 'pu.factor'])->groupBy('product_id');

        return view('pages.documents.form-stock', compact('doc', 'row', 'lines', 'from') + [
            // shortcut: semua produk dimuat ke halaman, ganti dengan pencarian saat produk lebih dari sekitar 2.000
            'products' => DB::table('products')->where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name'])->map(fn ($p) => (array) $p + ['units' => $units[$p->id] ?? []]),
        ]);
    }

    private function lines(DocumentType $doc, int $id): Collection
    {
        $query = DB::table("$doc->lines as l")->where('l.doc_id', $id)->orderBy('l.id');
        if ($doc->type === 'penerimaan') {
            return $query->join('purchase_order_lines as o', 'o.id', 'l.po_line_id')->join('products as p', 'p.id', 'o.product_id')->join('units as u', 'u.id', 'o.unit_id')
                ->get(['l.*', 'p.name', 'p.sku', 'u.code as unit', 'o.qty as ordered', 'o.unit_price']);
        }
        $query->join('products as p', 'p.id', 'l.product_id');

        return in_array('unit_id', $doc->config['line'], true)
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
}
