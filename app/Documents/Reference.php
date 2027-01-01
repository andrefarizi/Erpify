<?php

namespace App\Documents;

use App\Support\Modules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Hubungan antar dokumen lewat nomornya, misalnya faktur yang dibuat dari surat jalan. */
final class Reference
{
    /** Mencari dokumen dari nomornya di cabang yang sedang dibuka. */
    public static function find(string $number): ?object
    {
        $where = ['number' => $number, 'branch_id' => session('branch_id')];
        if ($row = DB::table('records')->where($where)->first()) {
            return (object) ['doc' => Modules::documents()[$row->type], 'row' => $row];
        }
        foreach (array_filter(Modules::documents(), fn ($d) => ! $d->isRecord) as $doc) {
            if ($row = DB::table($doc->table)->where($where)->first()) {
                return (object) compact('doc', 'row');
            }
        }

        return null;
    }

    /**
     * Semua dokumen yang terhubung, ke belakang dan ke depan.
     *
     * @return array<string, Collection> jenis => dokumen
     */
    public static function chain(DocumentType $doc, object $row): array
    {
        $found = [$doc->type => [$row->id => $row]];
        for ($up = (object) ['doc' => $doc, 'row' => $row]; $up && ($source = self::sourceOf($up->doc, $up->row)) && count($found) < 12;) {
            if ($up = self::find($source)) {
                $found[$up->doc->type][$up->row->id] = $up->row;
            }
        }
        $numbers = array_filter(array_merge(...array_values(array_map(fn ($rows) => array_column($rows, 'number'), $found))));
        for ($step = 0; $numbers && $step < 6; $step++) {
            $next = DB::table('records')->where('branch_id', session('branch_id'))->whereIn('source', $numbers)->where('status', '<>', 'void')->orderBy('id')->get()
                ->each(function ($r) use (&$found) {
                    $found[$r->type][$r->id] = $r;
                })->pluck('number');
            foreach (['pesanan' => ['purchase_orders', 'id in (select o.doc_id from purchase_order_lines o join purchase_requisition_lines l on l.id = o.requisition_line_id join purchase_requisitions r on r.id = l.doc_id where r.number = any(?))'],
                'penerimaan' => ['goods_receipts', 'po_id in (select id from purchase_orders where number = any(?))']] as $type => [$table, $sql]) {
                foreach (DB::table($table)->whereRaw($sql, ['{'.implode(',', $numbers).'}'])->where('status', '<>', 'void')->orderBy('id')->get() as $r) {
                    $found[$type][$r->id] = $r;
                    $next->push($r->number);
                }
            }
            $numbers = array_diff($next->filter()->unique()->all(), $numbers);
        }

        return array_map(collect(...), $found);
    }

    private static function sourceOf(DocumentType $doc, object $row): ?string
    {
        return match ($doc->type) {
            'pesanan' => DB::table('purchase_requisitions as r')->join('purchase_requisition_lines as l', 'l.doc_id', 'r.id')->join('purchase_order_lines as o', 'o.requisition_line_id', 'l.id')->where('o.doc_id', $row->id)->value('r.number'),
            'penerimaan' => DB::table('purchase_orders')->where('id', $row->po_id)->value('number'),
            default => $row->source ?? null,
        };
    }
}
