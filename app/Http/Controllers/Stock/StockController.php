<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('stock.view');
        $warehouses = DB::table('warehouses')->where('branch_id', session('branch_id'))->orderBy('name')->pluck('name', 'id');
        $total = DB::table('stock_balances')->whereIn('warehouse_id', $warehouses->keys())->groupBy('product_id')->selectRaw('product_id, sum(qty) as qty, sum(value) as value');
        $rows = DB::table('products as p')->leftJoinSub($total, 's', 's.product_id', 'p.id')
            ->when($request->string('q')->trim()->value(), function ($query, $q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('p.name', 'ilike', $like)->orWhere('p.sku', 'ilike', $like));
            })
            ->when($request->boolean('menipis'), fn ($q) => $q->whereRaw('coalesce(s.qty, 0) < p.min_stock'))
            ->orderBy('p.name')->selectRaw('p.id, p.sku, p.name, p.min_stock, coalesce(s.qty, 0) as qty, coalesce(s.value, 0) as value')->paginate(15)->withQueryString();
        $balances = DB::table('stock_balances')->whereIn('product_id', $rows->pluck('id'))->whereIn('warehouse_id', $warehouses->keys())->get()->groupBy('product_id')->map->pluck('qty', 'warehouse_id');

        return view('pages.stock.index', compact('warehouses', 'rows', 'balances'));
    }

    public function card(Request $request, int $id): View
    {
        Gate::authorize('stock.view');
        $product = DB::table('products')->find($id) ?? abort(404);
        $warehouses = DB::table('warehouses')->where('branch_id', session('branch_id'))->orderBy('name')->pluck('name', 'id');
        $warehouse = $warehouses->has($request->integer('gudang')) ? $request->integer('gudang') : $warehouses->keys()->first();
        $balance = DB::table('stock_balances')->where(['product_id' => $id, 'warehouse_id' => $warehouse])->first();
        $rows = DB::table('stock_movements')->where(['product_id' => $id, 'warehouse_id' => $warehouse])
            ->selectRaw('id, qty, value, moved_on, source_type, source_id, sum(qty) over (order by id) as balance')
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('pages.stock.card', compact('product', 'warehouses', 'warehouse', 'balance', 'rows') + ['sources' => source_documents($rows->items())]);
    }
}
