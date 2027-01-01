<?php

namespace App\Documents;

use App\Support\Field;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Dokumen pembelian dan gudang yang mengubah stok atau jurnal. Aturannya dijaga database/schema. */
final class StockHandler implements Handler
{
    /** Isian kepala dokumen yang punya kolom sendiri. Sisanya disimpan di kolom data. */
    private const COLUMNS = ['vendor_id', 'warehouse_id', 'to_warehouse_id', 'account_id', 'note', 'reason'];

    /** Isian baris => kolom tabel. */
    private const LINE = ['barang' => 'product_id', 'satuan' => 'unit_id', 'jumlah' => 'qty', 'perubahan' => 'qty', 'diterima' => 'qty', 'harga' => 'unit_price', 'nilai' => 'value'];

    /** Kolom yang dipakai tiap jenis dokumen, selain product_id dan qty. */
    private const USES = ['permintaan' => ['unit_id'], 'pesanan' => ['unit_id', 'unit_price'], 'penerimaan' => [], 'transfer' => [], 'penyesuaian' => ['value']];

    public function create(DocumentType $doc, string $from): View|RedirectResponse
    {
        if ($doc->type === 'penerimaan' && ! $from) {
            $orders = DB::table('purchase_orders as d')->where(['d.branch_id' => session('branch_id'), 'd.status' => 'approved'])
                ->selectRaw('d.id, d.number, d.doc_date, (select name from partners where id = d.vendor_id) as party')
                ->orderBy('d.id')->get()->filter(fn ($o) => $this->remaining('penerimaan', $o->id)->isNotEmpty());

            return view('pages.documents.pick', compact('doc', 'orders'));
        }
        $data = $lines = [];
        if ($from) {
            $source = Reference::find($from) ?? abort(404);
            [$data, $lines] = match ($doc->type.'<'.$source->doc->type) {
                'pesanan<permintaan', 'penerimaan<pesanan' => [$this->fromSource($doc, $source), $this->remaining($doc->type, $source->row->id)->all()],
                'penyesuaian<stok-opname' => $this->fromCount($source),
                'permintaan<suku-cadang', 'permintaan<anggaran-proyek' => [[], []],
                default => abort(404),
            };
            abort_unless($source->row->status === 'approved' || $doc->type === 'penyesuaian' || $source->row->status === 'posted', 404);
            if (in_array($doc->type, ['pesanan', 'penerimaan'], true) && ! $lines) {
                return back()->withErrors(['aturan' => 'Semua barang di dokumen ini sudah diproses.']);
            }
        }

        return $this->form($doc, null, $data, $lines, $from);
    }

    public function edit(DocumentType $doc, object $row): View
    {
        return $this->form($doc, $row, self::header($doc, $row), $this->lines($doc, $row->id, true), $doc->type === 'penerimaan' ? DB::table('purchase_orders')->where('id', $row->po_id)->value('number') : '');
    }

    /** Isian kepala dokumen, dari kolom tabel dan kolom data. */
    public static function header(DocumentType $doc, object $row): array
    {
        $data = json_decode($row->data, true);
        foreach (self::COLUMNS as $key) {
            if (isset($row->$key)) {
                $data[$key] = $row->$key;
            }
        }
        if ($doc->type === 'pesanan') {
            $data['pemasok'] = DB::table('partners')->where('id', $row->vendor_id)->value('name');
        } elseif ($doc->type === 'penerimaan') {
            $order = DB::table('purchase_orders as o')->join('partners as p', 'p.id', 'o.vendor_id')->where('o.id', $row->po_id)->first(['o.number', 'p.name']);
            $data = ['pesanan' => $order->number, 'pemasok' => $order->name] + $data;
        }
        foreach (['warehouse_id' => ['gudang', 'dari_gudang'], 'to_warehouse_id' => ['ke_gudang']] as $column => $names) {
            if (isset($row->$column)) {
                $data += array_fill_keys($names, DB::table('warehouses')->where('id', $row->$column)->value('name'));
            }
        }

        return $data;
    }

    public function validated(Request $request, DocumentType $doc, ?object $row): array
    {
        $data = array_map(fn (Field $f, $key) => [$key, $f->clean($request->input("data.$key"))], $doc->fields, array_keys($doc->fields));
        $fields = array_filter(array_combine(array_map(fn ($c) => $c->key, $doc->lineForm), array_map(fn ($c) => $c->field, $doc->lineForm)));
        $lines = array_filter((array) $request->input('lines', []), is_array(...));
        foreach ($lines as &$line) {
            foreach ($line as $key => $value) {
                $line[$key] = isset($fields[$key]) && ($fields[$key]->isNumber()) ? $fields[$key]->clean($value) : $value;
            }
        }
        unset($line);
        $qty = ['penerimaan' => 'diterima', 'penyesuaian' => 'perubahan'][$doc->type] ?? 'jumlah';
        if ($doc->type === 'penerimaan') {
            $lines = array_filter($lines, fn ($l) => (float) ($l['diterima'] ?? 0) !== 0.0); // barang yang belum datang dilewati
        }
        $request->merge(['data' => array_column($data, 1, 0) + ['catatan' => $request->input('data.catatan')], 'lines' => array_values($lines)]);

        $rules = ['lines' => 'required|array|min:1|max:200', 'data.catatan' => 'nullable|string|max:1000'];
        $labels = ['lines' => 'barang', 'data.catatan' => 'catatan', 'lines.*.po_line_id' => 'barang'];
        foreach ($doc->fields as $name => $field) {
            $rules["data.$name"] = [...$field->rules(), ...($name === 'to_warehouse_id' ? ['different:data.warehouse_id'] : [])];
            $labels["data.$name"] = lcfirst($field->label);
        }
        if (isset($rules['data.dari_permintaan'])) {
            $rules['data.dari_permintaan'][0] = 'nullable'; // pesanan boleh dibuat tanpa permintaan
        }
        $date = $doc->config['date'] ?? null;
        if ($date) {
            array_push($rules["data.$date"], 'after:2000-01-01', 'before_or_equal:today');
        }
        $max = 'numeric|max:99999999999';
        $rules += ["lines.*.$qty" => $doc->type === 'penyesuaian' ? "required|$max|min:-99999999999|not_in:0" : "required|$max|gt:0"]
            + ($doc->type === 'penerimaan' ? ['lines.*.po_line_id' => 'bail|required|integer|exists:purchase_order_lines,id'] : ['lines.*.barang' => 'bail|required|integer|exists:products,id'])
            + (in_array('unit_id', self::USES[$doc->type], true) ? ['lines.*.satuan' => 'bail|required|integer|exists:product_units,unit_id'] : [])
            + (in_array('unit_price', self::USES[$doc->type], true) ? ['lines.*.harga' => "required|$max|min:0", 'lines.*.requisition_line_id' => 'bail|nullable|integer|exists:purchase_requisition_lines,id'] : [])
            + ($doc->type === 'penyesuaian' ? ['lines.*.nilai' => "nullable|$max|min:-99999999999"] : []);
        foreach ($fields as $name => $field) {
            $labels["lines.*.$name"] = lcfirst($field->label);
            if (isset($doc->columns[$name]) && ! isset(self::LINE[$name])) {
                $rules["lines.*.$name"] = 'nullable|string|max:100';
            }
        }
        $input = $request->validate($rules, attributes: $labels);

        $values = array_filter($input['data'], fn ($v) => $v !== null && $v !== '');
        $header = array_intersect_key($values, array_flip(self::COLUMNS)) + array_fill_keys(array_intersect(self::COLUMNS, array_keys($doc->fields)), null)
            + ['doc_date' => $date ? $values[$date] : ($row->doc_date ?? today()->toDateString()), 'data' => json_encode((object) array_diff_key($values, array_flip([...self::COLUMNS, 'pesanan'])), JSON_UNESCAPED_UNICODE)];
        if ($doc->type === 'penerimaan') {
            $header['po_id'] = $row->po_id ?? DB::table('purchase_orders')->where(['number' => $values['pesanan'], 'branch_id' => session('branch_id')])->value('id');
        }

        return [$header, array_map(function ($l) use ($doc, $qty) {
            $out = ['qty' => $l[$qty], 'data' => json_encode((object) array_filter(array_diff_key($l, self::LINE + ['po_line_id' => 1, 'requisition_line_id' => 1]), fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_UNICODE)];
            $out += $doc->type === 'penerimaan' ? ['po_line_id' => $l['po_line_id']] : ['product_id' => $l['barang']];
            foreach (self::USES[$doc->type] as $column) {
                $out[$column] = match ($column) {
                    'unit_id' => $l['satuan'],
                    'unit_price' => $l['harga'],
                    'value' => $l[$qty] > 0 ? abs($l['nilai'] ?? throw ValidationException::withMessages(['lines' => 'Isi nilai untuk barang yang bertambah.'])) : null,
                };
            }
            if ($doc->type === 'pesanan') {
                $out['requisition_line_id'] = $l['requisition_line_id'] ?? null;
            }

            return $out;
        }, $input['lines'])];
    }

    /** @param bool $ids mengisi barang dan satuan dengan id, untuk formulir */
    public function lines(DocumentType $doc, int $id, bool $ids = false): array
    {
        $query = DB::table("$doc->lines as l")->where('l.doc_id', $id)->orderBy('l.id');
        if ($doc->type === 'penerimaan') {
            $rows = $query->join('purchase_order_lines as o', 'o.id', 'l.po_line_id')->join('products as p', 'p.id', 'o.product_id')->join('units as u', 'u.id', 'o.unit_id')
                ->get(['l.*', 'p.name', 'p.sku', 'u.name as unit', 'o.qty as ordered', 'o.unit_price']);

            return $rows->map(fn ($l) => ['barang' => $l->name, 'sku' => $l->sku, 'dipesan' => angka($l->ordered).' '.lcfirst($l->unit), 'diterima' => $ids ? $l->qty + 0 : angka($l->qty).' '.lcfirst($l->unit), 'po_line_id' => $l->po_line_id] + json_decode($l->data, true) + ['rusak' => '0'])->all();
        }
        $query->join('products as p', 'p.id', 'l.product_id');
        $query = in_array('unit_id', self::USES[$doc->type], true) ? $query->join('units as u', 'u.id', 'l.unit_id')->join('product_units as f', fn ($j) => $j->on('f.product_id', 'p.id')->on('f.unit_id', 'u.id'))
            : $query->leftJoin('product_units as f', fn ($j) => $j->on('f.product_id', 'p.id')->where('f.factor', 1))->leftJoin('units as u', 'u.id', 'f.unit_id');
        $rows = $query->get(['l.*', 'p.name', 'p.sku', 'u.id as uid', 'u.name as unit', 'f.factor']);
        $cost = $this->costs($rows->pluck('product_id')->all());

        return $rows->map(fn ($l) => array_filter(json_decode($l->data, true) + [
            'barang' => $ids ? $l->product_id : $l->name, 'sku' => $l->sku, 'satuan' => $ids ? $l->uid : $l->unit, 'jumlah' => $l->qty + 0, 'requisition_line_id' => $l->requisition_line_id ?? null,
            'harga' => isset($l->unit_price) ? $l->unit_price + 0 : null, 'total' => isset($l->unit_price) ? round($l->qty * $l->unit_price, 2) : null,
            'sisa_stok' => $cost[$l->product_id]->qty ?? 0, 'perkiraan_harga' => round($l->qty * $l->factor * ($cost[$l->product_id]->cost ?? 0)),
        ] + ($doc->type === 'penyesuaian' ? $this->adjusted($id, $l, $cost) : []), fn ($v) => $v !== null))->all();
    }

    public function chain(DocumentType $doc, object $row): array
    {
        return Reference::chain($doc, $row);
    }

    /** Stok sebelum dan sesudah penyesuaian. Yang sudah diposting dibaca dari pergerakan stoknya. */
    private function adjusted(int $id, object $line, Collection $cost): array
    {
        $move = DB::table('stock_movements')->where(['source_type' => 'stock_adjustments', 'source_id' => $id, 'product_id' => $line->product_id])->orderBy('id')->first();
        $now = $cost[$line->product_id]->qty ?? 0;
        $before = $move ? DB::table('stock_movements')->where(['warehouse_id' => $move->warehouse_id, 'product_id' => $line->product_id])->where('id', '<', $move->id)->sum('qty') : $now;

        return ['sebelum' => $before + 0, 'perubahan' => $line->qty + 0, 'sesudah' => $before + $line->qty, 'nilai' => $move ? $move->value + 0 : ($line->value ?? round($line->qty * ($cost[$line->product_id]->cost ?? 0)))];
    }

    /** @return Collection<int, object{qty: float, cost: float}> stok dan harga pokok rata-rata per barang di cabang ini */
    private function costs(array $products): Collection
    {
        return DB::table('stock_balances as b')->join('warehouses as w', 'w.id', 'b.warehouse_id')->where('w.branch_id', session('branch_id'))->whereIn('b.product_id', $products)
            ->groupBy('b.product_id')->selectRaw('b.product_id, trim_scale(sum(b.qty)) as qty, coalesce(sum(b.value) / nullif(sum(b.qty), 0), 0) as cost')->get()->keyBy('product_id')
            ->map(fn ($r) => (object) ['qty' => $r->qty + 0, 'cost' => (float) $r->cost]);
    }

    private function fromSource(DocumentType $doc, object $source): array
    {
        $from = self::header($source->doc, $source->row);
        if ($doc->type === 'pesanan') {
            return ['dari_permintaan' => $source->row->number, 'dikirim_ke' => $from['untuk_gudang'] ?? null, 'perkiraan_tiba' => $from['dibutuhkan'] ?? null];
        }

        return ['pesanan' => $source->row->number, 'warehouse_id' => DB::table('warehouses')->where(['branch_id' => session('branch_id'), 'name' => $from['dikirim_ke'] ?? ''])->value('id')];
    }

    /** Penyesuaian dari stok opname: hanya barang yang selisih. */
    private function fromCount(object $source): array
    {
        $data = json_decode($source->row->data, true);
        $products = DB::table('products')->pluck('id', 'name');
        $lines = array_filter($source->doc->handler()->lines($source->doc, $source->row->id), fn ($l) => ($l['selisih'] ?? 0) != 0 && isset($products[$l['barang'] ?? '']));

        return [
            ['warehouse_id' => DB::table('warehouses')->where('name', $data['gudang'] ?? '')->value('id'), 'reason' => 'Selisih opname', 'dari_opname' => $source->row->number],
            array_values(array_map(fn ($l) => ['barang' => $products[$l['barang']], 'perubahan' => $l['selisih'], 'nilai' => abs($l['nilai_selisih'] ?? 0)], $lines)),
        ];
    }

    private function form(DocumentType $doc, ?object $row, array $data, array $lines, string $from): View
    {
        $units = DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->orderBy('pu.factor')
            ->get(['pu.product_id', 'u.id', 'u.name', 'pu.factor'])->groupBy('product_id');
        // shortcut: semua produk dimuat ke halaman, ganti dengan pencarian saat produk lebih dari sekitar 2.000
        $products = DB::table('products')->where('is_active', true)->orderBy('name')->get(['id', 'sku', 'name', 'price', 'data']);
        $cost = $this->costs($products->pluck('id')->all());

        return view('pages.documents.form', compact('doc', 'row', 'data') + [
            'source' => $from ? (object) ['row' => (object) ['number' => $from]] : null,
            'lines' => old('lines', $lines ?: [[]]),
            'options' => ['barang' => $products->pluck('name', 'id')->all(), 'satuan' => []],
            'products' => $doc->type === 'penerimaan' ? null : $products->map(fn ($p) => ['id' => $p->id, 'units' => $units[$p->id] ?? [], 'stock' => $cost[$p->id]->qty ?? 0, 'cost' => $cost[$p->id]->cost ?? 0, 'rack' => json_decode($p->data, true)['rak_utama'] ?? '']),
        ]);
    }

    /** Baris dokumen asal yang belum diproses, sudah berbentuk baris dokumen baru. */
    private function remaining(string $type, int $from): Collection
    {
        [$source, $done] = $type === 'pesanan'
            ? ['purchase_requisition_lines', "select sum(x.qty) from purchase_order_lines x join purchase_orders h on h.id = x.doc_id where x.requisition_line_id = l.id and h.status not in ('void', 'rejected')"]
            : ['purchase_order_lines', "select sum(x.qty) from goods_receipt_lines x join goods_receipts h on h.id = x.doc_id where x.po_line_id = l.id and h.status = 'posted'"];

        return DB::table("$source as l")->join('products as p', 'p.id', 'l.product_id')->join('units as u', 'u.id', 'l.unit_id')
            ->where('l.doc_id', $from)->orderBy('l.id')
            ->selectRaw("l.id, l.product_id, l.unit_id, l.qty as ordered, l.qty - coalesce(($done), 0) as qty, p.name, p.sku, p.data, u.name as unit")
            ->get()->filter(fn ($l) => $l->qty > 0)
            ->map(fn ($l) => $type === 'pesanan'
                ? ['requisition_line_id' => $l->id, 'barang' => $l->product_id, 'satuan' => $l->unit_id, 'jumlah' => $l->qty + 0]
                : ['po_line_id' => $l->id, 'barang' => $l->name, 'sku' => $l->sku, 'dipesan' => angka($l->ordered).' '.lcfirst($l->unit), 'diterima' => $l->qty + 0, 'rusak' => '0', 'rak' => json_decode($l->data, true)['rak_utama'] ?? null])->values();
    }
}
