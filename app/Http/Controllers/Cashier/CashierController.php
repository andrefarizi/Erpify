<?php

namespace App\Http\Controllers\Cashier;

use App\Documents\Writer;
use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Layar kasir. Hasilnya disimpan sebagai dokumen transaksi. */
class CashierController extends Controller
{
    public function show(): View
    {
        Gate::authorize('kasir.create');
        $doc = Modules::documents()['transaksi'];

        return view('pages.cashier.register', [
            'products' => DB::table('products')->where('is_active', true)->where('price', '>', 0)->orderBy('name')->get(['id', 'sku', 'name', 'price']),
            'registers' => $doc->fields['mesin']->options(),
            'payments' => $doc->fields['bayar']->options(),
            'done' => session('done') ? DB::table('records')->where('type', 'transaksi')->find(session('done')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kasir.create');
        $doc = Modules::documents()['transaksi'];
        $data = $request->validate([
            'pelanggan' => 'nullable|string|max:200', 'mesin' => $doc->fields['mesin']->rules(), 'bayar' => $doc->fields['bayar']->rules(), 'diterima' => $doc->fields['diterima']->rules(),
            'items' => 'required|array|min:1|max:200', 'items.*' => 'required|integer|min:1|max:9999',
        ], ['items.required' => 'Pilih barang dulu.'], ['bayar' => 'cara bayar', 'diterima' => 'uang diterima', 'items.*' => 'jumlah']);

        // Harga selalu dibaca dari database, bukan dari layar.
        $products = DB::table('products')->where('is_active', true)->whereIn('id', array_filter(array_keys($data['items']), is_int(...)))->get(['id', 'name', 'price']);
        if ($products->count() !== count($data['items'])) {
            throw ValidationException::withMessages(['items' => 'Ada barang yang sudah tidak dijual. Muat ulang halaman ini.']);
        }
        $lines = $products->map(fn ($p) => ['barang' => $p->name, 'jumlah' => $data['items'][$p->id], 'harga' => $p->price])->all();
        $total = array_sum(array_map($doc->lineAmount(...), $lines));
        if ($data['bayar'] === 'Tunai' && ($data['diterima'] ?? 0) < $total) {
            throw ValidationException::withMessages(['diterima' => 'Uang diterima kurang dari '.rupiah($total).'.']);
        }

        $customer = $data['pelanggan'] ?? 'Pelanggan umum';
        $id = app(Writer::class)->save($doc, [
            'doc_date' => today()->toDateString(), 'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'party' => $customer, 'amount' => $total,
            'data' => json_encode(['pelanggan' => $customer, 'mesin' => $data['mesin'], 'bayar' => $data['bayar'], 'diterima' => $data['bayar'] === 'Tunai' ? $data['diterima'] : null], JSON_UNESCAPED_UNICODE),
        ], array_map(fn ($l) => ['data' => json_encode($l, JSON_UNESCAPED_UNICODE)], $lines), submit: true);

        return redirect()->route('cashier')->with('done', $id);
    }
}
