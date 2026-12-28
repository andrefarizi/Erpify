<?php

$lines = ['Barang', ['barang' => 'Barang|product', 'jumlah' => 'Jumlah|number|24;10;48', 'harga' => 'Harga|money|32000;118000;78000']];

return [
    'title' => 'Penjualan', 'icon' => 'receipt-2', 'color' => 'bg-modul-merah-muda', 'order' => 30, 'pinned' => true,
    'about' => 'Dari penawaran sampai faktur.',
    'records' => [
        'penawaran' => [
            'prefix' => 'QT', 'title' => 'Penawaran', 'one' => 'penawaran', 'party' => 'pelanggan', 'total' => 'jumlah*harga',
            'about' => 'Harga yang ditawarkan ke pelanggan sebelum mereka memesan.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'berlaku_sampai' => 'Berlaku sampai|date', 'catatan' => 'Catatan?|text|Harga termasuk ongkos kirim'],
            'lines' => $lines, 'labels' => ['approved' => 'Dikirim', 'posted' => 'Diterima'],
            'next' => ['pesanan-penjualan', 'Buat pesanan', 'Pelanggan setuju? Buat pesanannya dari penawaran ini.'],
        ],
        'pesanan-penjualan' => [
            'prefix' => 'SO', 'title' => 'Pesanan penjualan', 'one' => 'pesanan penjualan', 'party' => 'pelanggan', 'total' => 'jumlah*harga',
            'about' => 'Barang yang dipesan pelanggan dan harus dikirim.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'kirim_sebelum' => 'Kirim sebelum|date', 'alamat' => 'Alamat kirim|text|Jl. Asia 210;Jl. Jamin Ginting 301;Jl. Halat 31'],
            'lines' => $lines, 'labels' => ['approved' => 'Siap dikirim', 'posted' => 'Selesai'],
            'next' => ['surat-jalan', 'Kirim barang', 'Siapkan barang di gudang, lalu buat surat jalan.'],
        ],
        'surat-jalan' => [
            'prefix' => 'SJ', 'title' => 'Surat jalan', 'one' => 'surat jalan', 'party' => 'pelanggan',
            'about' => 'Barang yang dibawa pengemudi ke pelanggan.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'alamat' => 'Alamat kirim|text|Jl. Asia 210;Jl. Jamin Ginting 301', 'kendaraan' => 'Kendaraan|data:kendaraan', 'pengemudi' => 'Pengemudi|data:karyawan'],
            'lines' => ['Barang yang dikirim', ['barang' => 'Barang|product', 'jumlah' => 'Jumlah|number|24;10;48']],
            'labels' => ['approved' => 'Di jalan', 'posted' => 'Diterima'],
            'next' => ['faktur', 'Terbitkan faktur', 'Barang sudah diterima? Tagih pelanggan dengan faktur.'],
        ],
        'faktur' => [
            'prefix' => 'INV', 'title' => 'Faktur', 'one' => 'faktur', 'party' => 'pelanggan', 'total' => 'jumlah*harga',
            'about' => 'Tagihan ke pelanggan untuk barang yang sudah dikirim.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'jatuh_tempo' => 'Jatuh tempo|date'],
            'lines' => $lines, 'labels' => ['approved' => 'Belum dibayar', 'posted' => 'Lunas'],
            'next' => ['uang-masuk', 'Catat pembayaran', 'Catat saat pelanggan sudah membayar.'],
        ],
        'retur-penjualan' => [
            'prefix' => 'RTR', 'title' => 'Retur penjualan', 'one' => 'retur penjualan', 'party' => 'pelanggan', 'total' => 'jumlah*harga',
            'about' => 'Barang yang dikembalikan pelanggan.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'alasan' => 'Alasan|text|Kemasan penyok;Salah kirim'],
            'lines' => $lines, 'labels' => ['approved' => 'Menunggu barang'],
        ],
    ],
];
