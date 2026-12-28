<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function index(Request $request, string $type): View
    {
        Gate::authorize('master_data.view');
        $master = config("masters.$type");
        $rows = $this->query($master)
            ->when($request->string('q')->trim()->value(), function ($query, $q) use ($master) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere($master['code'], 'ilike', $like));
            })->orderBy($master['code'] === 'code' && $type === 'akun' ? 'code' : 'name')->paginate(15)->withQueryString();

        return view('masters.index', compact('type', 'master', 'rows'));
    }

    public function create(string $type): View
    {
        return $this->form($type, null);
    }

    public function edit(string $type, int $id): View
    {
        return $this->form($type, $this->query(config("masters.$type"))->find($id) ?? abort(404));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $master = $this->authorized($type);
        $data = $this->validated($request, $type, $master);
        DB::transaction(function () use ($request, $type, $master, $data) {
            $id = DB::table($master['table'])->insertGetId($data + ($master['where'] ?? []) + (isset($master['branch']) ? ['branch_id' => session('branch_id')] : []));
            if ($type === 'produk') {
                DB::table('product_units')->insert(['product_id' => $id, 'unit_id' => $request->integer('unit_id'), 'factor' => 1]);
            }
        });

        return redirect()->route('masters.index', $type)->with('ok', ucfirst($master['one']).' ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $master = $this->authorized($type);
        $this->query($master)->find($id) ?? abort(404);
        $data = $this->validated($request, $type, $master, $id);
        DB::table($master['table'])->where('id', $id)->update($data);

        return redirect()->route('masters.index', $type)->with('ok', ucfirst($master['one']).' disimpan.');
    }

    public function addUnit(Request $request, int $id): RedirectResponse
    {
        $this->authorized('produk');
        DB::table('products')->find($id) ?? abort(404);
        $data = $request->validate(['unit_id' => 'bail|required|integer|exists:units,id', 'factor' => 'required|numeric|gt:0|max:999999|not_in:1'], attributes: ['unit_id' => 'satuan', 'factor' => 'isi']);
        DB::table('product_units')->insert($data + ['product_id' => $id]);

        return back()->with('ok', 'Satuan ditambahkan.');
    }

    private function authorized(string $type): array
    {
        Gate::authorize('master_data.manage');

        return config("masters.$type");
    }

    private function query(array $master)
    {
        return DB::table($master['table'])->where($master['where'] ?? [])
            ->when(isset($master['branch']), fn ($q) => $q->where('branch_id', session('branch_id')));
    }

    private function validated(Request $request, string $type, array $master, ?int $id = null): array
    {
        $rules = $labels = [];
        foreach ($master['fields'] as $name => $field) {
            [$labels[$name], $kind, $rules[$name]] = $field;
            if ($kind === 'checkbox') {
                $request->merge([$name => $request->boolean($name)]);
            }
        }
        if ($type === 'produk' && ! $id) {
            $request->validate(['unit_id' => 'bail|required|integer|exists:units,id'], attributes: ['unit_id' => 'satuan dasar']);
        }

        return $request->validate($rules, attributes: array_map(lcfirst(...), $labels));
    }

    private function form(string $type, ?object $row): View
    {
        $master = $this->authorized($type);

        return view('masters.form', compact('type', 'master', 'row') + [
            'units' => $type === 'produk' ? DB::table('units')->orderBy('name')->pluck('name', 'id') : [],
            'productUnits' => $type === 'produk' && $row ? DB::table('product_units as pu')->join('units as u', 'u.id', 'pu.unit_id')->where('pu.product_id', $row->id)->orderBy('pu.factor')->get(['u.name', 'pu.factor']) : [],
        ]);
    }
}
