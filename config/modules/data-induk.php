<?php

$partner = ['code' => 'Kode|text', 'name' => 'Nama|text', 'npwp' => 'NPWP?|text'];

return [
    'title' => 'Data induk', 'icon' => 'package', 'color' => 'bg-modul-abu', 'order' => 60, 'pinned' => true,
    'about' => 'Data yang dipakai semua modul.',
    'masters' => [
        'produk' => ['table' => 'products', 'title' => 'Produk', 'one' => 'produk', 'about' => 'Barang yang dibeli, disimpan, dan dijual.', 'code' => 'sku', 'fields' => ['sku' => 'Kode|text', 'name' => 'Nama produk|text', 'price' => 'Harga jual|money', 'min_stock' => 'Stok minimum|number', 'is_active' => 'Aktif|checkbox']],
        'pemasok' => ['table' => 'partners', 'where' => ['is_vendor' => true], 'title' => 'Pemasok', 'one' => 'pemasok', 'about' => 'Perusahaan tempat membeli barang.', 'fields' => $partner],
        'pelanggan' => ['table' => 'partners', 'where' => ['is_customer' => true], 'title' => 'Pelanggan', 'one' => 'pelanggan', 'about' => 'Toko dan grosir yang membeli barang.', 'fields' => $partner],
        'gudang' => ['table' => 'warehouses', 'branch' => true, 'title' => 'Gudang', 'one' => 'gudang', 'about' => 'Tempat barang disimpan di cabang ini.', 'fields' => ['code' => 'Kode|text', 'name' => 'Nama gudang|text']],
        'satuan' => ['table' => 'units', 'title' => 'Satuan', 'one' => 'satuan', 'about' => 'Satuan hitung barang, seperti pcs dan dus.', 'fields' => ['code' => 'Kode|text', 'name' => 'Nama satuan|text']],
        'akun' => ['table' => 'accounts', 'title' => 'Bagan akun', 'one' => 'akun', 'about' => 'Akun untuk jurnal dan laporan keuangan.', 'fields' => ['code' => 'Kode|text', 'name' => 'Nama akun|text', 'type' => 'Jenis|pilih:asset=Aset/liability=Kewajiban/equity=Ekuitas/revenue=Pendapatan/expense=Beban']],
    ],
];
