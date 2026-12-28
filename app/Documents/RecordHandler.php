<?php

namespace App\Documents;

use App\Support\Modules;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Dokumen umum di tabel records. Bentuk isiannya dibaca dari config/modules. */
final class RecordHandler implements Handler
{
    public function create(DocumentType $doc, int $from): View
    {
        $source = $from ? $this->source($doc, $from) : null;

        return $this->form($doc, null, $source ? $this->copy($doc, $source) : [[], []], $source);
    }

    public function edit(DocumentType $doc, object $row): View
    {
        return $this->form($doc, $row, [json_decode($row->data, true), $this->lines($row->id)], null);
    }

    public function validated(Request $request, DocumentType $doc, ?object $row): array
    {
        // Baris yang dibiarkan kosong tidak dianggap salah.
        $lines = array_filter((array) $request->input('lines', []), fn ($l) => is_array($l) && array_filter($l, fn ($v) => $v !== null && $v !== ''));
        $request->merge(['lines' => array_values($lines)]);

        $rules = ['doc_date' => 'required|date_format:Y-m-d|after:2000-01-01|before_or_equal:today', 'lines' => 'required|array|min:1|max:200'];
        $labels = ['doc_date' => 'tanggal', 'lines' => lcfirst($doc->config['lines'][0])];
        foreach (['data' => $doc->fields, 'lines.*' => $doc->columns] as $prefix => $fields) {
            foreach ($fields as $name => $field) {
                $rules["$prefix.$name"] = $field->rules();
                $labels["$prefix.$name"] = lcfirst($field->label);
            }
        }
        $data = $request->validate($rules, attributes: $labels);

        $header = [
            'doc_date' => $data['doc_date'],
            'party' => $doc->fields[$doc->config['party']]->show($data['data'][$doc->config['party']]),
            'amount' => isset($doc->config['total']) ? array_sum(array_map($doc->lineAmount(...), $data['lines'])) : null,
            'data' => json_encode($data['data'], JSON_UNESCAPED_UNICODE),
        ];
        if (! $row) {
            $header += ['type' => $doc->type, 'prefix' => $doc->config['prefix']];
            $header['source_id'] = $request->integer('dari') ? $this->source($doc, $request->integer('dari'))->id : null;
        }

        return [$header, array_map(fn ($l) => ['data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $data['lines'])];
    }

    public function detail(DocumentType $doc, object $row): array
    {
        return ['data' => json_decode($row->data, true), 'lines' => $this->lines($row->id)];
    }

    public function chain(DocumentType $doc, object $row): array
    {
        $chain = [$doc->type => collect([$row])];
        for ($up = $row; $up->source_id && ($up = DB::table('records')->find($up->source_id));) {
            $chain = [$up->type => collect([$up])] + $chain;
        }
        $ids = collect([$row->id]);
        for ($next = $doc->next; $next; $next = Modules::documents()[$next[0]]->next) {
            $chain[$next[0]] = DB::table('records')->where('type', $next[0])->whereIn('source_id', $ids)->where('status', '<>', 'void')->orderBy('id')->get(['id', 'number', 'status']);
            $ids = $chain[$next[0]]->pluck('id');
        }

        return count($chain) > 1 ? $chain : [];
    }

    public function hasNext(DocumentType $doc, object $row): bool
    {
        return in_array($row->status, ['approved', 'posted'], true)
            && ! DB::table('records')->where(['source_id' => $row->id, 'type' => $doc->next[0]])->where('status', '<>', 'void')->exists();
    }

    private function form(DocumentType $doc, ?object $row, array $values, ?object $source): View
    {
        [$data, $lines] = $values;

        return view('pages.documents.form-record', compact('doc', 'row', 'data', 'source') + [
            'lines' => old('lines', $lines ?: [[]]),
            'options' => array_map(fn ($c) => $c->options(), $doc->columns),
        ]);
    }

    private function lines(int $id): array
    {
        return DB::table('record_lines')->where('doc_id', $id)->orderBy('id')->pluck('data')->map(fn ($d) => json_decode($d, true))->all();
    }

    /** Dokumen sebelumnya harus sudah disetujui dan memang mengarah ke jenis ini. */
    private function source(DocumentType $doc, int $id): object
    {
        $source = DB::table('records')->where(['id' => $id, 'branch_id' => session('branch_id')])->whereIn('status', ['approved', 'posted'])->first() ?? abort(404);
        (Modules::documents()[$source->type]->next[0] ?? null) === $doc->type || abort(404);

        return $source;
    }

    /** Menyalin isian yang nama dan jenisnya sama dari dokumen sebelumnya, supaya tidak diketik ulang. */
    private function copy(DocumentType $doc, object $source): array
    {
        $from = Modules::documents()[$source->type];
        $same = fn (array $values, array $a, array $b) => array_filter($values, fn ($key) => isset($a[$key], $b[$key]) && [$a[$key]->kind, $a[$key]->arg] === [$b[$key]->kind, $b[$key]->arg], ARRAY_FILTER_USE_KEY);
        $lines = array_filter(array_map(fn ($l) => $same($l, $from->columns, $doc->columns), $this->lines($source->id)));
        if (! $lines && $source->amount !== null && isset($doc->columns['uraian'], $doc->columns['nilai'])) {
            $lines = [['uraian' => $source->number, 'nilai' => $source->amount + 0]];
        }

        return [$same(json_decode($source->data, true), $from->fields, $doc->fields), $lines];
    }
}
