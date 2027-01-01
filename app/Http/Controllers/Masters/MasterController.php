<?php

namespace App\Http\Controllers\Masters;

use App\Documents\ChangeLog;
use App\Http\Controllers\Controller;
use App\Support\MasterProfile;
use App\Support\MasterType;
use App\Support\MasterWriter;
use App\Support\Modules;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman semua data induk, baik yang punya tabel sendiri maupun yang disimpan di entries. */
class MasterController extends Controller
{
    public function __construct(private readonly MasterWriter $writer) {}

    public function index(Request $request, string $type): View
    {
        $master = $this->master($type, 'view');
        $query = $this->query($master)->when($request->string('q')->trim()->value(), function ($query, $q) use ($master) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere($master->code, 'ilike', $like));
        });
        $counts = ['Semua' => (clone $query)->count()];
        foreach ($master->config['tabs'] as $name => $rule) {
            $counts[$name] = $this->filter(clone $query, $master, $rule)->count();
        }
        $tab = (string) $request->query('tab');
        if ($rule = $master->config['tabs'][$tab] ?? null) {
            $this->filter($query, $master, $rule);
        }
        $rows = $query->orderBy(in_array($type, ['akun'], true) ? 'code' : 'id')->paginate(8)->withQueryString()->through(fn ($row) => MasterProfile::values($master, $row));

        return view('pages.masters.index', compact('master', 'rows', 'counts', 'tab'));
    }

    public function show(Request $request, string $type, int $id): View
    {
        $master = $this->master($type, 'view');
        $row = $this->find($master, $id);
        $values = MasterProfile::values($master, $row);
        $tabs = ['Ringkasan', ...($master->config['detail_tabs'] ?? []), 'Riwayat perubahan'];
        $tab = in_array($request->query('tab'), $tabs, true) ? $request->query('tab') : 'Ringkasan';

        return view('pages.masters.show', compact('master', 'row', 'values', 'tabs', 'tab') + [
            'profile' => new MasterProfile($master, $row, $values),
            'changes' => $tab === 'Riwayat perubahan' ? ChangeLog::rows($master->table, $id, $master->known) : [],
        ]);
    }

    public function create(string $type): View
    {
        return $this->form($type, null);
    }

    public function edit(string $type, int $id): View
    {
        return $this->form($type, $id);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $master = $this->master($type, 'manage');
        $input = $this->validated($request, $master);
        $id = DB::transaction(function () use ($request, $master, $input, $type) {
            $id = $this->writer->store($master, $input);
            if ($type === 'produk') {
                $this->saveUnits($request, $id);
            }

            return $id;
        });

        return redirect()->route('masters.show', [$type, $id])->with('ok', ucfirst($master->one).' ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $master = $this->master($type, 'manage');
        $this->find($master, $id);
        $input = $this->validated($request, $master);
        DB::transaction(function () use ($request, $master, $input, $type, $id) {
            $this->writer->update($master, $id, $input);
            if ($type === 'produk') {
                $this->saveUnits($request, $id);
            }
        });

        return redirect()->route('masters.show', [$type, $id])->with('ok', ucfirst($master->one).' disimpan.');
    }

    /** Menonaktifkan atau mengaktifkan lagi. Data lama tetap tersimpan karena masih dipakai dokumen. */
    public function toggle(Request $request, string $type, int $id): RedirectResponse
    {
        $master = $this->master($type, 'manage');
        $row = $this->find($master, $id);
        abort_unless(property_exists($row, 'is_active'), 404);
        if ($type === 'pengguna' && $id === $request->user()->id) {
            return back()->withErrors(['aturan' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }
        $reason = $row->is_active ? $request->validate(['alasan' => 'required|string|max:500'])['alasan'] : null;
        DB::table($master->table)->where('id', $id)->update(['is_active' => ! $row->is_active, 'data' => json_encode(['alasan_nonaktif' => $reason] + json_decode($row->data, true), JSON_UNESCAPED_UNICODE)]);

        return redirect()->route('masters.show', [$type, $id])->with('ok', ucfirst($master->one).($row->is_active ? ' dinonaktifkan.' : ' diaktifkan lagi.'));
    }

    private function master(string $type, string $action): MasterType
    {
        $master = Modules::masters()[$type];
        Gate::authorize($master->ability($action));

        return $master;
    }

    private function query(MasterType $master): Builder
    {
        $computed = implode('', array_map(fn ($sql, $name) => ", $sql as $name", $master->config['computed'] ?? [], array_keys($master->config['computed'] ?? [])));

        return DB::table("$master->table as t")->selectRaw("t.*$computed")->where($master->where())
            ->when(isset($master->config['branch']), fn ($q) => $q->where('branch_id', session('branch_id')))
            // Tabel users dipakai semua perusahaan, jadi dibatasi lewat user_roles yang terkunci per perusahaan.
            ->when($master->table === 'users', fn ($q) => $q->whereExists(fn ($w) => $w->from('user_roles as r')->whereColumn('r.user_id', 't.id')));
    }

    private function find(MasterType $master, int $id): object
    {
        return $this->query($master)->where('t.id', $id)->first() ?? abort(404);
    }

    /** Aturan tab: aktif, nonaktif, undangan, atau isian=nilai. */
    private function filter(Builder $query, MasterType $master, string $rule): Builder
    {
        [$key, $value] = explode('=', $rule, 2) + [1 => null];

        return match (true) {
            $rule === 'undangan' => $query->where('is_active', true)->whereNull('last_login_at'),
            $rule === 'aktif' && $master->table === 'users' => $query->where('is_active', true)->whereNotNull('last_login_at'),
            $value === null => $query->where('is_active', $rule === 'aktif'),
            in_array($key, MasterWriter::COLUMNS[$master->table], true) => $query->where($key, $value),
            default => $query->whereIn("data->$key", explode('|', $value)),
        };
    }

    private function validated(Request $request, MasterType $master): array
    {
        [$rules, $labels] = $this->writer->rules($master);

        return $request->merge($this->writer->clean($master, $request->all()))->validate($rules, attributes: $labels);
    }

    /** Satuan lain produk, misalnya 1 dus = 48 pcs. Isi yang sudah dipakai dokumen ditolak database. */
    private function saveUnits(Request $request, int $id): void
    {
        $lines = array_filter((array) $request->input('units', []), fn ($u) => is_array($u) && ($u['satuan'] ?? null) && ($u['isi'] ?? null));
        $request->merge(['units' => array_values(array_map(fn ($u) => ['satuan' => $u['satuan'], 'isi' => (float) str_replace(['.', ','], ['', '.'], $u['isi'])], $lines))]);
        $units = $request->validate(['units.*.satuan' => 'required|string|exists:units,name', 'units.*.isi' => 'required|numeric|gt:0|max:999999|not_in:1'], attributes: ['units.*.satuan' => 'satuan', 'units.*.isi' => 'isi'])['units'] ?? [];
        foreach ($units as $u) {
            DB::table('product_units')->updateOrInsert(['product_id' => $id, 'unit_id' => MasterWriter::unit($u['satuan'])], ['factor' => $u['isi']]);
        }
    }

    private function form(string $type, ?int $id): View
    {
        $master = $this->master($type, 'manage');
        $row = $id ? $this->find($master, $id) : null;

        return view('pages.masters.form', compact('master', 'row') + [
            'values' => $row ? MasterProfile::values($master, $row) : [],
            'units' => $type === 'produk' ? DB::table('units')->orderBy('name')->pluck('name', 'name')->all() : [],
            'productUnits' => $type === 'produk' && $row ? DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->where('pu.product_id', $row->id)->where('pu.factor', '<>', 1)->orderByDesc('pu.factor')->get(['u.name', 'pu.factor'])->all() : [],
        ]);
    }
}
