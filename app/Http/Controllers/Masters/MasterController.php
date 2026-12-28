<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Support\MasterType;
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
    public function index(Request $request, string $type): View
    {
        $master = $this->master($type, 'view');
        $rows = $this->query($master)
            ->when($request->string('q')->trim()->value(), function ($query, $q) use ($master) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere($master->code, 'ilike', $like));
            })->orderBy($type === 'akun' ? 'code' : 'name')->paginate(15)->withQueryString()->through(fn ($row) => $this->unpack($master, $row));

        return view('pages.masters.index', compact('master', 'rows'));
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
        $data = $this->validated($request, $master);
        if ($type === 'produk') {
            $unit = $request->validate(['unit_id' => 'bail|required|integer|exists:units,id'], attributes: ['unit_id' => 'satuan dasar'])['unit_id'];
        }
        DB::transaction(function () use ($master, $data, $type, &$unit) {
            $id = DB::table($master->table)->insertGetId($data + $master->where() + (isset($master->config['branch']) ? ['branch_id' => session('branch_id')] : []));
            if ($type === 'produk') {
                DB::table('product_units')->insert(['product_id' => $id, 'unit_id' => $unit, 'factor' => 1]);
            }
        });

        return redirect()->route('masters.index', $type)->with('ok', ucfirst($master->one).' ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $master = $this->master($type, 'manage');
        $this->query($master)->find($id) ?? abort(404);
        DB::table($master->table)->where('id', $id)->update($this->validated($request, $master));

        return redirect()->route('masters.index', $type)->with('ok', ucfirst($master->one).' disimpan.');
    }

    public function addUnit(Request $request, int $id): RedirectResponse
    {
        $this->master('produk', 'manage');
        DB::table('products')->find($id) ?? abort(404);
        $data = $request->validate(['unit_id' => 'bail|required|integer|exists:units,id', 'factor' => 'required|numeric|gt:0|max:999999|not_in:1'], attributes: ['unit_id' => 'satuan', 'factor' => 'isi']);
        DB::table('product_units')->insert($data + ['product_id' => $id]);

        return back()->with('ok', 'Satuan ditambahkan.');
    }

    private function master(string $type, string $action): MasterType
    {
        $master = Modules::masters()[$type];
        Gate::authorize($master->ability($action));

        return $master;
    }

    private function query(MasterType $master): Builder
    {
        return DB::table($master->table)->where($master->where())
            ->when(isset($master->config['branch']), fn ($q) => $q->where('branch_id', session('branch_id')));
    }

    /** Isian tambahan di entries disimpan sebagai JSON, di halaman dibaca seperti kolom biasa. */
    private function unpack(MasterType $master, object $row): object
    {
        return $master->isEntry ? (object) (json_decode($row->data, true) + (array) $row) : $row;
    }

    private function validated(Request $request, MasterType $master): array
    {
        $rules = $labels = [];
        foreach ($master->fields as $name => $field) {
            $rules[$name] = $field->rules();
            $labels[$name] = lcfirst($field->label);
            if ($field->kind === 'checkbox') {
                $request->merge([$name => $request->boolean($name)]);
            }
        }
        $data = $request->validate($rules, attributes: $labels);
        if (! $master->isEntry) {
            return $data;
        }
        $columns = array_flip(['code', 'name', 'is_active']);

        return array_intersect_key($data, $columns) + ['data' => json_encode((object) array_diff_key($data, $columns), JSON_UNESCAPED_UNICODE)];
    }

    private function form(string $type, ?int $id): View
    {
        $master = $this->master($type, 'manage');
        $row = $id ? $this->unpack($master, $this->query($master)->find($id) ?? abort(404)) : null;

        return view('pages.masters.form', compact('master', 'row') + [
            'units' => $type === 'produk' ? DB::table('units')->orderBy('name')->pluck('name', 'id') : [],
            'productUnits' => $type === 'produk' && $row ? DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->where('pu.product_id', $row->id)->orderBy('pu.factor')->get(['u.name', 'pu.factor']) : [],
        ]);
    }
}
