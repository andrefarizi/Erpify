<?php

namespace App\Documents;

use App\Support\Field;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Dokumen umum di tabel records. Bentuk isiannya dibaca dari config/modules. */
final class RecordHandler implements Handler
{
    /** Isian baris yang boleh diisi dari isian lain di dokumen sebelumnya. */
    private const LINE_ALIASES = ['dipesan' => ['jumlah'], 'dikirim' => ['jumlah'], 'jumlah' => ['dikirim', 'diterima']];

    /** Keterangan yang diisi dari isian lain di dokumen sebelumnya. */
    private const ALIASES = ['untuk' => ['produk', 'peralatan'], 'barang' => ['produk'], 'masalah' => ['barang'], 'pelanggan' => ['pelanggan'], 'pemasok' => ['pemasok'], 'kampanye' => ['kegiatan']];

    /** Keterangan yang diisi nama pembuat dokumen. */
    private const AUTHOR = ['karyawan', 'dibuat_oleh', 'diminta_oleh', 'dilaporkan', 'diambil', 'disusun_oleh', 'diterima_oleh', 'kasir'];

    public function create(DocumentType $doc, string $from): View|RedirectResponse
    {
        $source = $from ? $this->source($doc, $from) : null;

        return $this->form($doc, null, $source ? $this->copy($doc, $source) : [], $source ? $this->copyLines($doc, $source) : [], $source);
    }

    public function edit(DocumentType $doc, object $row): View
    {
        return $this->form($doc, $row, json_decode($row->data, true), $this->lines($doc, $row->id), null);
    }

    public function validated(Request $request, DocumentType $doc, ?object $row): array
    {
        $input = array_map(fn (Field $f, $key) => [$key, $f->clean($request->input("data.$key"))], $doc->fields, array_keys($doc->fields));
        // Baris yang dibiarkan kosong tidak dianggap salah.
        $lines = array_filter((array) $request->input('lines', []), fn ($l) => is_array($l) && array_filter($l, fn ($v) => $v !== null && $v !== ''));
        $known = $this->lineFields($doc);
        $request->merge([
            'data' => array_column($input, 1, 0) + ['catatan' => $request->input('data.catatan')],
            'lines' => array_map(fn ($l) => $this->clean($known, $l), array_values($lines)),
        ]);

        $rules = ['lines' => 'required|array|min:1|max:200', 'data.catatan' => 'nullable|string|max:1000'];
        $labels = ['lines' => lcfirst($doc->config['lines']['title']), 'data.catatan' => 'catatan'];
        foreach ($doc->fields as $name => $field) {
            $rules["data.$name"] = $field->rules();
            $labels["data.$name"] = lcfirst($field->label);
        }
        if ($date = $doc->config['date'] ?? null) {
            $rules["data.$date"] = [...$rules["data.$date"], 'after:2000-01-01', 'before_or_equal:today'];
        }
        foreach ($known as $name => $field) {
            $rules["lines.*.$name"] = isset($doc->columns[$name]) ? $field->rules() : ['nullable', ...array_slice($field->rules(), 1)];
            $labels["lines.*.$name"] = lcfirst($field->label);
        }
        $data = $request->validate($rules, attributes: $labels);

        $values = array_filter($data['data'], fn ($v) => $v !== null && $v !== '');
        $number = $row->source ?? $this->sourceNumber($doc, $values) ?? $request->string('dari')->value();
        $source = $number ? $this->source($doc, $number) : null;
        $values += $row ? json_decode($row->data, true) : [];
        $values += $source ? $this->copy($doc, $source) : [];
        foreach (array_intersect(self::AUTHOR, array_keys($doc->known)) as $key) {
            $values[$key] ??= $request->user()->name;
        }
        $lines = array_map(fn ($l) => $doc->calculate(array_filter($l, fn ($v) => $v !== null && $v !== '')), $data['lines']);
        $values = Derived::fill($doc, $values, $lines);

        $header = [
            'doc_date' => $date ? $values[$date] : ($row->doc_date ?? today()->toDateString()),
            'party' => $this->party($doc, $values),
            'amount' => $doc->amount($values, $lines),
            'data' => json_encode($values, JSON_UNESCAPED_UNICODE),
        ] + ($row ? [] : ['type' => $doc->type, 'prefix' => $doc->config['prefix'], 'source' => $number ?: null]);

        return [$header, array_map(fn ($l) => ['data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $lines)];
    }

    public function lines(DocumentType $doc, int $id): array
    {
        return DB::table('record_lines')->where('doc_id', $id)->orderBy('id')->pluck('data')->map(fn ($d) => json_decode($d, true))->all();
    }

    public function chain(DocumentType $doc, object $row): array
    {
        return Reference::chain($doc, $row);
    }

    private function form(DocumentType $doc, ?object $row, array $data, array $lines, ?object $source): View
    {
        return view('pages.documents.form', compact('doc', 'row', 'data', 'source') + [
            'lines' => old('lines', $lines ?: [[]]),
            'options' => array_map(fn (Field $f) => $f->options(), $this->lineFields($doc)),
            'products' => null,
        ]);
    }

    /** Isian baris yang bisa diketik, termasuk kolom angka polos yang tidak dihitung otomatis. */
    private function lineFields(DocumentType $doc): array
    {
        $out = $doc->columns;
        foreach ($doc->lineForm as $column) {
            if ($column->fixed && ! $column->stamp && $column->field && ! isset($doc->formulas()[$column->key])) {
                $out[$column->key] = $column->field;
            }
        }

        return $out;
    }

    /** @param array<string, Field> $fields */
    private function clean(array $fields, array $line): array
    {
        foreach ($line as $key => $value) {
            $line[$key] = isset($fields[$key]) ? $fields[$key]->clean($value) : $value;
        }

        return $line;
    }

    private function party(DocumentType $doc, array $values): string
    {
        $key = $doc->config['party'];

        return $key === 'doc_date' || ! isset($doc->known[$key]) ? '-' : $doc->known[$key]->show($values[$key] ?? null);
    }

    private function sourceNumber(DocumentType $doc, array $values): ?string
    {
        foreach ($doc->fields as $key => $field) {
            if ($field->kind === 'doc' && isset($values[$key])) {
                return $values[$key];
            }
        }

        return null;
    }

    /** Dokumen sebelumnya harus sudah disetujui. */
    private function source(DocumentType $doc, string $number): object
    {
        $source = Reference::find($number) ?? abort(404);
        in_array($source->row->status, ['approved', 'posted'], true) || abort(404);

        return $source;
    }

    /** Menyalin isian yang nama dan jenisnya sama dari dokumen sebelumnya, supaya tidak diketik ulang. */
    private function copy(DocumentType $doc, object $source): array
    {
        $from = $source->doc->isRecord ? json_decode($source->row->data, true) : StockHandler::header($source->doc, $source->row);
        $out = [];
        foreach ($doc->known as $key => $field) {
            if ($field->kind === 'doc') {
                $out[$key] = $field->arg === $source->doc->type ? $source->row->number : ($from[$key] ?? null);

                continue;
            }
            foreach ([$key, ...(self::ALIASES[$key] ?? [])] as $name) {
                $other = $source->doc->known[$name] ?? null;
                if (isset($from[$name]) && $other && ([$other->kind, $other->arg] === [$field->kind, $field->arg] || $field->kind === 'text' || $name !== $key)) {
                    $out[$key] ??= $from[$name];
                }
            }
        }

        return array_filter($out, fn ($v) => $v !== null);
    }

    private function copyLines(DocumentType $doc, object $source): array
    {
        $rows = $source->doc->handler()->lines($source->doc, $source->row->id);
        $fields = array_filter(array_combine(array_map(fn ($c) => $c->key, $doc->lineForm), array_map(fn ($c) => $c->field, $doc->lineForm)));
        $out = [];
        foreach ($rows as $row) {
            $line = [];
            foreach ($fields as $key => $field) {
                foreach ([$key, ...(self::LINE_ALIASES[$key] ?? [])] as $name) {
                    if (isset($row[$name]) && ! isset($line[$key])) {
                        $line[$key] = $row[$name];
                    }
                }
            }
            if ($line && isset($line[array_key_first($fields)])) {
                $out[] = $line;
            }
        }
        // Pembayaran mencatat nomor tagihan atau fakturnya sebagai baris.
        foreach ($doc->columns as $key => $field) {
            if (! $out && $field->kind === 'doc' && $field->arg === $source->doc->type) {
                $left = $source->row->amount - $source->row->paid;
                $out[] = [$key => $source->row->number, 'dibayar' => $left] + array_fill_keys(array_filter(array_keys($fields), fn ($k) => str_starts_with($k, 'sisa_')), $left) + ['jatuh_tempo' => json_decode($source->row->data, true)['jatuh_tempo'] ?? null];
            }
        }

        return $out;
    }
}
