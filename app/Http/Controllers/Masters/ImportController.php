<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Support\Field;
use App\Support\MasterType;
use App\Support\MasterWriter;
use App\Support\Modules;
use App\Support\Spreadsheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Impor data induk dari Excel dalam tiga langkah: unggah, periksa, selesai. */
class ImportController extends Controller
{
    private const MAX_ROWS = 2000;

    public function __construct(private readonly MasterWriter $writer) {}

    public function create(Request $request, string $type): View
    {
        $master = $this->master($type);
        $rows = Cache::get($this->key($type));
        $result = session('impor');
        session()->keep('impor'); // masih dipakai tombol unduh baris yang dilewati
        $groups = $rows && ! $result ? $this->inspect($master, $rows) : null;
        $tab = in_array($request->query('tab'), ['baru', 'lama'], true) ? $request->query('tab') : ($groups && $groups['salah'] ? 'salah' : 'baru');

        return view('pages.masters.import', compact('master', 'groups', 'result', 'tab') + ['step' => $result ? 3 : ($rows ? 2 : 1), 'total' => count($rows ?? []), 'columns' => $this->columns($master)]);
    }

    public function template(string $type): StreamedResponse
    {
        $master = $this->master($type);

        return $this->csv("Contoh impor $master->title.csv", [array_map(fn (Field $f) => $f->label, $master->fields), array_map(fn (Field $f) => $f->example, $master->fields)]);
    }

    /** Langkah pertama: membaca berkas. ?ulang=1 membuang berkas yang sedang diperiksa. */
    public function check(Request $request, string $type): RedirectResponse
    {
        $master = $this->master($type);
        if ($request->boolean('ulang')) {
            Cache::forget($this->key($type));

            return redirect()->route('masters.import', $type);
        }
        $file = $request->validate(['berkas' => 'required|file|extensions:xlsx,csv|max:10240'], ['berkas.*' => 'Pilih berkas Excel (.xlsx) atau CSV, paling besar 10 MB.'])['berkas'];
        try {
            $lines = Spreadsheet::read($file);
        } catch (RuntimeException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }
        $head = array_map(fn ($t) => mb_strtolower(trim($t)), array_shift($lines) ?? []);
        $at = array_filter(array_map(fn (Field $f) => array_search(mb_strtolower($f->label), $head, true), $master->fields), fn ($i) => $i !== false);
        if (! isset($at['name']) || ! $lines || count($lines) > self::MAX_ROWS) {
            return back()->withErrors(['berkas' => isset($at['name']) ? 'Berkasnya kosong atau lebih dari '.angka(self::MAX_ROWS).' baris.' : 'Judul kolomnya tidak dikenali. Pakai berkas contoh supaya kolomnya sesuai.']);
        }
        $rows = [];
        foreach ($lines as $i => $line) {
            $rows[$i + 2] = array_map(fn ($c) => mb_substr($line[$c] ?? '', 0, 1000), $at);
        }
        Cache::put($this->key($type), $rows, now()->addHours(2));

        return redirect()->route('masters.import', $type);
    }

    /** Langkah kedua: menyimpan baris yang benar. Baris bermasalah yang diperbaiki di tabel ikut diperiksa lagi. */
    public function store(Request $request, string $type): RedirectResponse
    {
        $master = $this->master($type);
        $rows = Cache::get($this->key($type)) ?? abort(404);
        foreach ((array) $request->input('baris', []) as $n => $fixed) {
            if (isset($rows[$n]) && is_array($fixed)) {
                $rows[$n] = array_map(strval(...), array_intersect_key(array_filter($fixed, is_scalar(...)), $master->fields)) + $rows[$n];
            }
        }
        $groups = $this->inspect($master, $rows);
        if ($request->input('aksi') === 'periksa' || ! ($groups['baru'] || $groups['lama'])) {
            Cache::put($this->key($type), $rows, now()->addHours(2));

            return redirect()->route('masters.import', $type);
        }
        DB::transaction(function () use ($master, $groups) {
            foreach ($groups['baru'] as $row) {
                $this->writer->store($master, $row['input']);
            }
            foreach ($groups['lama'] as $row) {
                $this->writer->update($master, $row['id'], $row['input']);
            }
        });
        Cache::forget($this->key($type));

        return redirect()->route('masters.import', $type)->with('impor', ['baru' => count($groups['baru']), 'lama' => count($groups['lama']), 'dilewati' => array_map(fn ($r) => $r['raw'] + ['masalah' => $r['masalah']], $groups['salah'])]);
    }

    /** Baris yang dilewati di impor terakhir, lengkap dengan alasannya. */
    public function skipped(string $type): StreamedResponse
    {
        $master = $this->master($type);
        session()->keep('impor');
        $rows = session('impor')['dilewati'] ?? abort(404);
        $fields = $master->fields;

        return $this->csv("Baris dilewati $master->title.csv", [[...array_map(fn (Field $f) => $f->label, array_values($fields)), 'Masalah'], ...array_map(fn ($r) => [...array_map(fn ($name) => $r[$name] ?? '', array_keys($fields)), $r['masalah']], $rows)]);
    }

    /** @return array{salah: array, baru: array, lama: array} nomor baris => isi dan hasil pemeriksaannya */
    private function inspect(MasterType $master, array $rows): array
    {
        [$rules, $labels] = $this->writer->rules($master);
        $key = isset($master->fields[$master->code]) ? $master->code : 'name';
        $known = DB::table($master->table)->where($master->where())->pluck('id', $key)->mapWithKeys(fn ($id, $k) => [mb_strtolower($k) => $id])->all();
        $seen = [];
        foreach ($rows as $n => $row) {
            $seen[mb_strtolower($row[$key] ?? '')][] = $n;
        }
        $out = ['salah' => [], 'baru' => [], 'lama' => []];
        foreach ($rows as $n => $row) {
            $id = $known[mb_strtolower($row[$key] ?? '')] ?? null;
            $check = Validator::make($this->writer->clean($master, array_filter($row, fn ($v) => $v !== '')), $rules, [], $labels);
            $twice = count($seen[mb_strtolower($row[$key] ?? '')]) > 1 && ($row[$key] ?? '') !== '';
            $problem = $twice ? "{$master->fields[$key]->label} dipakai dua kali, di baris ".implode(' dan ', $seen[mb_strtolower($row[$key])]) : ($check->fails() ? $check->errors()->first() : null);
            $out[$problem ? 'salah' : ($id ? 'lama' : 'baru')][$n] = ['raw' => $row, 'id' => $id, 'masalah' => $problem, 'input' => $problem ? [] : $check->validated()];
        }

        return $out;
    }

    /** Kolom yang ditampilkan di langkah periksa: kode, nama, dan dua isian penting lain. */
    private function columns(MasterType $master): array
    {
        $names = array_keys($master->fields);

        return array_slice(array_unique([...array_intersect([$master->code, 'name', 'price'], $names), ...$names]), 0, $master->type === 'produk' ? 3 : 4);
    }

    private function csv(string $name, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => preg_replace('/^[=+@-](?=\D)/', "'$0", (string) $v), $row), ';', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function master(string $type): MasterType
    {
        $master = Modules::masters()[$type];
        Gate::authorize($master->ability('manage'));

        return $master;
    }

    private function key(string $type): string
    {
        return 'impor:'.session('company_id').':'.auth()->id().":$type";
    }
}
