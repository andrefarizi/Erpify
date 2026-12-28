<?php

namespace Database\Seeders;

use App\Documents\DocumentType;
use App\Http\Middleware\SetTenant;
use App\Support\Field;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Mengisi data induk dan dokumen umum semua modul dari contoh yang ditulis di config/modules. */
class RecordSeeder extends Seeder
{
    /** Umur dokumen dalam hari dan status akhirnya. */
    private const SAMPLES = [[142, 'posted'], [96, 'posted'], [58, 'posted'], [27, 'approved'], [9, 'approved'], [2, 'submitted'], [0, 'draft']];

    /** @var array<string, array<int, object>> dokumen yang sudah dibuat, per jenis dan urutan contoh */
    private array $made = [];

    public function run(): void
    {
        $company = DB::table('companies')->value('id');
        $branch = DB::table('branches')->where('code', 'MDN')->value('id');
        session(['branch_id' => $branch]);

        foreach (Modules::masters() as $type => $master) {
            foreach ($master->isEntry ? $master->fields['name']->examples : [] as $i => $name) {
                $data = array_map(fn (Field $f) => $this->example($f, null, $i, 0), array_diff_key($master->fields, array_flip(['code', 'name', 'is_active'])));
                DB::table('entries')->insert(['type' => $type, 'code' => sprintf('%s-%03d', $master->config['prefix'], $i + 1), 'name' => $name, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
            }
        }

        $users = DB::table('users')->whereIn('email', ['sari@tobarasa.test', 'yusuf@tobarasa.test', 'putri@tobarasa.test'])->pluck('id')->all();
        $approver = DB::table('users')->where('email', 'rina@tobarasa.test')->value('id');
        foreach (Modules::documents() as $doc) {
            if ($doc->isRecord) {
                foreach (self::SAMPLES as $i => [$age, $status]) {
                    SetTenant::use($company, $users[$i % count($users)]);
                    $id = $this->insert($doc, $branch, $i, $age);
                    foreach ($this->steps($doc, $status) as $step) {
                        SetTenant::use($company, $step === 'submitted' ? $users[$i % count($users)] : $approver);
                        DB::table('records')->where('id', $id)->update(['status' => $step]);
                    }
                }
            }
        }
        session()->forget('branch_id');
    }

    private function steps(DocumentType $doc, string $status): array
    {
        if ($doc->flow === 'direct') {
            return $status === 'draft' ? [] : ['posted'];
        }

        return ['draft' => [], 'submitted' => ['submitted'], 'approved' => ['submitted', 'approved'], 'posted' => ['submitted', 'approved', 'posted']][$status];
    }

    private function insert(DocumentType $doc, int $branch, int $i, int $age): int
    {
        $source = $this->source($doc, $i);
        $options = array_map(fn (Field $f) => $f->options(), $doc->fields);
        $data = [];
        foreach ($doc->fields as $name => $field) {
            $data[$name] = $source->data[$name] ?? $this->example($field, $options[$name], $i, $age);
        }
        $lines = [];
        $columnOptions = array_map(fn (Field $f) => $f->options(), $doc->columns);
        for ($n = 0; $n < max(2, ...array_map(fn (Field $f) => count($f->examples), array_values($doc->columns))); $n++) {
            foreach ($doc->columns as $name => $field) {
                $lines[$n][$name] = $this->example($field, $columnOptions[$name], $n, $age);
                if ($name === 'jumlah') {
                    $lines[$n][$name] += 2 * $i; // supaya nilai tiap contoh berbeda
                }
            }
        }
        $id = DB::table('records')->insertGetId([
            'branch_id' => $branch, 'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'doc_date' => today()->subDays($age), 'source_id' => $source?->id,
            'party' => $doc->fields[$doc->config['party']]->show($data[$doc->config['party']]), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'amount' => isset($doc->config['total']) ? array_sum(array_map($doc->lineAmount(...), $lines)) : null,
        ]);
        DB::table('record_lines')->insert(array_map(fn ($l) => ['doc_id' => $id, 'data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $lines));
        $this->made[$doc->type][$i] = (object) ['id' => $id, 'data' => $data];

        return $id;
    }

    /** Dokumen contoh yang sudah selesai dihubungkan ke dokumen sebelumnya. */
    private function source(DocumentType $doc, int $i): ?object
    {
        foreach (Modules::documents() as $type => $d) {
            if (($d->next[0] ?? null) === $doc->type && $i < 3) {
                return $this->made[$type][$i] ?? null;
            }
        }

        return null;
    }

    private function example(Field $field, ?array $options, int $i, int $age): string|int|float|null
    {
        $options ??= $field->kind === 'pilih' ? $field->options() : null;

        return match (true) {
            (bool) $options => array_keys($options)[$i % count($options)],
            $field->kind === 'date' => today()->subDays($age)->addDays(7 + $i)->toDateString(),
            $field->kind === 'datetime' => today()->subDays($age)->addDays(1)->format('Y-m-d').'T09:00',
            $field->examples === [] => null,
            $field->isNumber() => $field->examples[$i % count($field->examples)] + 0,
            default => $field->examples[$i % count($field->examples)],
        };
    }
}
