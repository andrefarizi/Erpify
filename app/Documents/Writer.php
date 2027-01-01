<?php

namespace App\Documents;

use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Menyimpan dokumen beserta barisnya. Nomor, stok, dan jurnal dibuat oleh trigger database. */
final class Writer
{
    public function __construct(private readonly Approvals $approvals) {}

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
                $this->submit($doc, $id);
            }

            return $id;
        });
    }

    /** Mengirim draf. Yang alurnya tidak meminta persetujuan untuk nilai ini langsung disetujui. */
    public function submit(DocumentType $doc, int $id): void
    {
        $this->move($doc, $id, $this->steps($doc, $id));
        if ($doc->flow === 'approval' && ! $this->approvals->start($doc, $id)) {
            $this->move($doc, $id, ['approved']);
        }
    }

    /** Beberapa jenis berhenti lebih awal: tagihan yang nilainya beda dengan barang datang, dan giro yang belum cair. */
    private function steps(DocumentType $doc, int $id): array
    {
        $row = $doc->isRecord ? DB::table($doc->table)->where('id', $id)->first(['amount', 'data', 'source']) : null;

        if ($doc->type === 'jurnal-umum') {
            $difference = (float) DB::table('record_lines')->where('doc_id', $id)->sum(DB::raw("coalesce((data->>'debit')::numeric, 0) - coalesce((data->>'kredit')::numeric, 0)"));
            if (round($difference, 2) !== 0.0) {
                throw ValidationException::withMessages(['aturan' => 'Jumlah debit dan kredit harus sama. Selisihnya '.rupiah(abs($difference)).'.']);
            }
        }

        return match ($doc->type) {
            'tagihan-pemasok' => $this->matches($row) ? ['submitted', 'approved'] : ['submitted'],
            'uang-masuk' => str_contains((string) (json_decode($row->data)->cara_bayar ?? ''), 'Giro') ? ['submitted', 'approved'] : ['submitted', 'approved', 'posted'],
            default => $doc->submitSteps(),
        };
    }

    /** Nilai tagihan dibandingkan dengan nilai barang yang diterima. Beda sampai seribu rupiah dianggap pembulatan. */
    private function matches(object $bill): bool
    {
        $type = Modules::documents()['penerimaan'];
        $received = DB::table('goods_receipts as d')->where('d.number', $bill->source)->selectRaw("{$type->sqlTotal()} as total")->value('total');

        return $received !== null && abs($received - $bill->amount) <= 1000;
    }

    /** @param list<string> $steps */
    public function move(DocumentType $doc, int $id, array $steps, array $data = []): void
    {
        foreach ($steps as $status) {
            DB::table($doc->table)->where('id', $id)->update(['status' => $status] + $data);
        }
    }
}
