<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\Inbox;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, Inbox $inbox): View
    {
        $branch = session('branch_id');
        $stock = DB::table('stock_balances as s')->join('warehouses as w', 'w.id', 's.warehouse_id')->where('w.branch_id', $branch);

        return view('pages.dashboard.home', [
            'waiting' => $inbox->waiting($request->user()->id),
            'value' => (clone $stock)->sum('s.value'),
            'toReceive' => DB::table('purchase_orders')->where(['branch_id' => $branch, 'status' => 'approved'])
                ->whereExists(fn ($q) => $q->from('purchase_order_lines as l')->whereColumn('l.doc_id', 'purchase_orders.id')
                    ->whereRaw("l.qty > coalesce((select sum(x.qty) from goods_receipt_lines x join goods_receipts g on g.id = x.doc_id where x.po_line_id = l.id and g.status = 'posted'), 0)"))->count(),
            'low' => DB::table('products as p')->leftJoinSub((clone $stock)->groupBy('s.product_id')->selectRaw('s.product_id, sum(s.qty) as qty'), 's', 's.product_id', 'p.id')
                ->where('p.is_active', true)->where('p.min_stock', '>', 0)->whereRaw('coalesce(s.qty, 0) < p.min_stock')
                ->orderByRaw('coalesce(s.qty, 0) / p.min_stock')->selectRaw('p.id, p.name, p.min_stock, coalesce(s.qty, 0) as qty')->get(),
        ]);
    }
}
