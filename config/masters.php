<?php

/* Data induk sederhana yang memakai satu controller. Isi field: [label, jenis, aturan]. */

$partner = [
    'code' => ['Kode', 'text', 'required|string|max:30'],
    'name' => ['Nama', 'text', 'required|string|max:150'],
    'npwp' => ['NPWP', 'text', 'nullable|string|max:30'],
];

return [
    'produk' => ['table' => 'products', 'title' => 'Produk', 'one' => 'produk', 'about' => 'Barang yang dibeli, disimpan, dan dijual.', 'code' => 'sku', 'fields' => [
        'sku' => ['Kode', 'text', 'required|string|max:50'],
        'name' => ['Nama produk', 'text', 'required|string|max:150'],
        'min_stock' => ['Stok minimum', 'number', 'required|numeric|min:0|max:99999999'],
        'is_active' => ['Aktif', 'checkbox', 'boolean'],
    ]],
    'pemasok' => ['table' => 'partners', 'title' => 'Pemasok', 'one' => 'pemasok', 'about' => 'Perusahaan tempat membeli barang.', 'code' => 'code', 'where' => ['is_vendor' => true], 'fields' => $partner],
    'pelanggan' => ['table' => 'partners', 'title' => 'Pelanggan', 'one' => 'pelanggan', 'about' => 'Toko dan grosir yang membeli barang.', 'code' => 'code', 'where' => ['is_customer' => true], 'fields' => $partner],
    'gudang' => ['table' => 'warehouses', 'title' => 'Gudang', 'one' => 'gudang', 'about' => 'Tempat barang disimpan di cabang ini.', 'code' => 'code', 'branch' => true, 'fields' => [
        'code' => ['Kode', 'text', 'required|string|max:30'], 'name' => ['Nama gudang', 'text', 'required|string|max:150'],
    ]],
    'satuan' => ['table' => 'units', 'title' => 'Satuan', 'one' => 'satuan', 'about' => 'Satuan hitung barang, seperti pcs dan dus.', 'code' => 'code', 'fields' => [
        'code' => ['Kode', 'text', 'required|string|max:20'], 'name' => ['Nama satuan', 'text', 'required|string|max:50'],
    ]],
    'akun' => ['table' => 'accounts', 'title' => 'Bagan akun', 'one' => 'akun', 'about' => 'Akun untuk jurnal dan laporan keuangan.', 'code' => 'code', 'fields' => [
        'code' => ['Kode', 'text', 'required|string|max:20'], 'name' => ['Nama akun', 'text', 'required|string|max:150'],
        'type' => ['Jenis', 'select', 'required|in:asset,liability,equity,revenue,expense', ['asset' => 'Aset', 'liability' => 'Kewajiban', 'equity' => 'Ekuitas', 'revenue' => 'Pendapatan', 'expense' => 'Beban']],
    ]],
];
