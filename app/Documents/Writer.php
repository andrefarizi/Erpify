<?php

namespace App\Documents;

use Illuminate\Support\Facades\DB;

/** Menyimpan dokumen beserta barisnya. Nomor, stok, dan jurnal dibuat oleh trigger database. */
final class Writer
{
    public function save(DocumentType $doc, array $header, array $lines, ?int $id = null, bool $submit = false): int
    {
        return DB::transaction(function () use ($doc, $header, $lines, $id, $submit) {
            if ($id) {
                DB::table($doc->table)->where('id', $id)->update($header);
                DB::table($doc->lines)->where('doc_id', $id)->delete();
            } else {
                $id = DB::table($doc->table)->insertGetId($header + ['branch_id' => session('branch_id')]);
            }
            DB::table($doc->lines)->insert(array_map(fn ($line) => $line + ['doc_id' => $id], $lines));
            if ($submit) {
                DB::table($doc->table)->where('id', $id)->update(['status' => $doc->submittedStatus()]);
            }

            return $id;
        });
    }
}
