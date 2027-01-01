<?php

namespace App\Summaries;

use App\Documents\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DataIndukSummary extends Summary
{
    public string $title = 'Ringkasan data induk';

    public string $about = 'Data yang dipakai semua modul';

    public function buttons(): array
    {
        return Gate::allows('master_data.manage') ? [['Impor dari Excel', 'upload', route('masters.import', 'produk')], ['Tambah produk', 'plus', route('masters.create', 'produk')]] : [];
    }

    public function tiles(): array
    {
        $products = DB::table('products')->where('is_active', true);
        $noBarcode = (clone $products)->whereRaw("coalesce(data->>'barcode', '') = ''")->count();
        $noTax = DB::table('partners')->where(['is_customer' => true, 'is_active' => true])->whereRaw("coalesce(npwp, data->>'npwp', '') = ''")->count();
        $vendors = DB::table('partners')->where('is_vendor', true)->selectRaw('count(*) as n, count(*) filter (where is_active) as active')->first();
        $over = DB::table('partners')->where('is_customer', true)->whereRaw("(data->>'piutang')::numeric > nullif((data->>'batas_kredit')::numeric, 0)")->count();
        $racks = DB::table('warehouses')->sum(DB::raw("coalesce((data->>'rak')::int, 0)"));
        $kinds = (clone $products)->groupByRaw('1')->orderByRaw('2 desc')->limit(5)->selectRaw("coalesce(data->>'kategori', 'Tanpa kategori') as name, count(*) as n")->pluck('n', 'name');
        $categories = DB::table('entries')->where(['type' => 'kategori', 'is_active' => true])->count();

        return [
            ['type' => 'feature', 'size' => '2x1', 'icon' => 'package', 'label' => 'Produk', 'note' => angka(DB::table('products')->count())." produk di $categories kategori", 'link' => 'Lihat semua', 'href' => route('masters.index', 'produk')],
            $this->hero('Perlu dilengkapi', (string) ($noBarcode + $noTax), 'Data belum lengkap', [["$noBarcode produk", 'Tanpa barcode', null, route('masters.index', 'produk')], ["$noTax pelanggan", 'Tanpa NPWP', null, route('masters.index', 'pelanggan')]], '1x2'),
            $this->stat('Pemasok', $vendors->n, "$vendors->active aktif", route('masters.index', 'pemasok')),
            $this->stat('Pelanggan', DB::table('partners')->where('is_customer', true)->count(), $over ? "$over lewat batas kredit" : 'semua di bawah batas kredit', route('masters.index', 'pelanggan')),
            $this->stat('Akun', DB::table('accounts')->count(), 'bagan akun', route('masters.index', 'akun')),
            $this->stat('Gudang', DB::table('warehouses')->count(), "dan $racks rak", route('masters.index', 'gudang')),
            $this->ranks('Produk per kategori', $kinds->all()),
            $this->rows('Baru diubah', app(AuditTrail::class)->recent(['products', 'partners', 'warehouses', 'accounts', 'units'], 4)),
        ];
    }
}
