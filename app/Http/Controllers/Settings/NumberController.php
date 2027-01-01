<?php

namespace App\Http\Controllers\Settings;

use App\Documents\DocumentType;
use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NumberController extends Controller
{
    /** Yang paling sering diatur, ditampilkan lebih dulu. */
    private const MAIN = ['permintaan', 'pesanan', 'penerimaan', 'pesanan-penjualan', 'faktur'];

    public function show(Request $request): View
    {
        Gate::authorize('users.manage');
        $branches = DB::table('branches')->orderBy('id')->get(['id', 'code', 'name']);
        $branch = $branches->firstWhere('id', $request->integer('cabang') ?: session('branch_id')) ?? abort(404);
        $formats = $this->formats();
        $last = DB::table('document_sequences')->where('branch_id', $branch->id)->get()->keyBy(fn ($s) => "$s->doc_type $s->period");
        $docs = collect(Modules::documents())->sortBy(fn ($d, $type) => array_search($type, self::MAIN, true) === false ? 99 : array_search($type, self::MAIN, true));

        return view('pages.settings.numbers', compact('branches', 'branch') + ['all' => $request->boolean('semua'), 'rows' => $docs->when(! $request->boolean('semua'), fn ($c) => $c->take(count(self::MAIN)))->map(function (DocumentType $d) use ($formats, $last, $branch) {
            $base = $d->config['prefix'];
            $format = $formats[$base] ?? (object) ['prefix' => $base, 'yearly' => false];
            $date = today();
            $latest = $last->keys()->filter(fn ($k) => str_starts_with($k, "$base "))->max();
            // Sebelum ada dokumen di bulan ini, contohnya melanjutkan bulan terakhir.
            $period = $latest ? substr($latest, strlen($base) + 1) : $date->format('Y/m');
            $shown = strlen($period) === 4 ? "$period/".$date->format('m') : $period;

            return (object) ['base' => $base, 'title' => $d->title, 'color' => $d->color, 'prefix' => $format->prefix, 'yearly' => $format->yearly, 'next' => sprintf('%s/%s/%s/%05d', $format->prefix, $branch->code, $shown, ($last["$base $period"]->last_number ?? 0) + 1)];
        })]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('users.manage');
        $known = array_map(fn ($d) => $d->config['prefix'], array_values(Modules::documents()));
        $input = array_intersect_key($request->validate(['nomor' => 'required|array', 'nomor.*.prefix' => 'required|string|regex:/^[A-Z0-9]{1,6}$/', 'nomor.*.yearly' => 'required|boolean'], ['nomor.*.prefix.regex' => 'Awalan hanya boleh huruf besar dan angka, paling banyak 6.'])['nomor'], array_flip($known));
        $taken = $this->formats()->mapWithKeys(fn ($f, $base) => [$base => $f->prefix])->all();
        $final = array_map(fn ($n) => $n['prefix'], $input) + $taken + array_combine($known, $known);
        if (count(array_unique($final)) < count($final)) {
            $twice = array_keys(array_filter(array_count_values($final), fn ($n) => $n > 1));

            return back()->withInput()->withErrors(['aturan' => 'Awalan '.implode(', ', $twice).' dipakai lebih dari satu jenis dokumen. Tiap jenis harus berbeda supaya nomornya tidak tertukar.']);
        }
        DB::transaction(function () use ($input) {
            DB::table('number_formats')->whereIn('doc_type', array_keys($input))->delete();
            DB::table('number_formats')->insert(array_map(fn ($n, $base) => ['doc_type' => $base, 'prefix' => $n['prefix'], 'yearly' => (bool) $n['yearly']], $input, array_keys($input)));
        });

        return back()->with('ok', 'Pola nomor disimpan. Dokumen yang sudah bernomor tidak berubah.');
    }

    private function formats(): Collection
    {
        return DB::table('number_formats')->get()->keyBy('doc_type');
    }
}
