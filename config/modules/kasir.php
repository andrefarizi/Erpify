<?php

$lines = ['Barang', ['barang' => 'Barang|product', 'jumlah' => 'Jumlah|number|2;1;3', 'harga' => 'Harga|money|32000;24000;19500']];
$cash = 'pilih:Tunai/QRIS/Kartu debit/Piutang toko';

return [
    'title' => 'Kasir', 'icon' => 'cash-register', 'color' => 'bg-modul-merah-muda', 'order' => 90,
    'about' => 'Penjualan langsung di toko.',
    'links' => [['Layar kasir', 'cashier', 'kasir.create', 'kasir']],
    'masters' => [
        'mesin-kasir' => [
            'title' => 'Mesin kasir', 'one' => 'mesin kasir', 'about' => 'Perangkat kasir di tiap toko.', 'prefix' => 'KSR',
            'name' => 'Nama mesin|text|Kasir 1;Kasir 2;Kasir Belawan',
            'fields' => ['tempat' => 'Tempat|text|Toko Gatot Subroto;Toko Gatot Subroto;Gerai Belawan', 'modal' => 'Modal awal|money|500000;500000;300000'],
        ],
    ],
    'records' => [
        'buka-kasir' => [
            'prefix' => 'BK', 'title' => 'Buka kasir', 'one' => 'pembukaan kasir', 'party' => 'kasir', 'total' => 'pecahan*lembar', 'flow' => 'direct',
            'about' => 'Modal awal yang diterima kasir di awal giliran.',
            'fields' => ['kasir' => 'Kasir|data:karyawan', 'mesin' => 'Mesin|data:mesin-kasir', 'giliran' => 'Giliran|pilih:Pagi/Sore'],
            'lines' => ['Hitung modal awal', ['pecahan' => 'Pecahan|pilih:100000=Rp100.000/50000=Rp50.000/20000=Rp20.000/10000=Rp10.000/5000=Rp5.000/2000=Rp2.000', 'lembar' => 'Lembar|number|4;8;10']],
            'labels' => ['posted' => 'Dibuka'],
            'next' => ['tutup-kasir', 'Tutup kasir', 'Di akhir giliran, hitung uang lalu tutup kasir.'],
        ],
        'transaksi' => [
            'prefix' => 'TRX', 'title' => 'Transaksi', 'one' => 'transaksi', 'party' => 'pelanggan', 'total' => 'jumlah*harga', 'flow' => 'direct',
            'about' => 'Semua penjualan dari mesin kasir.',
            'fields' => ['pelanggan' => 'Pelanggan|text|Pelanggan umum;Toko Amanah;Warung Bu Tini', 'mesin' => 'Mesin|data:mesin-kasir', 'bayar' => "Cara bayar|$cash", 'diterima' => 'Uang diterima?|money|150000'],
            'lines' => $lines, 'labels' => ['posted' => 'Lunas'],
            'next' => ['retur-kasir', 'Terima retur', 'Pelanggan bisa mengembalikan barang paling lama 7 hari.'],
        ],
        'retur-kasir' => [
            'prefix' => 'RK', 'title' => 'Retur kasir', 'one' => 'retur kasir', 'party' => 'pelanggan', 'total' => 'jumlah*harga', 'flow' => 'direct',
            'about' => 'Barang yang dikembalikan pembeli di kasir.',
            'fields' => ['pelanggan' => 'Pelanggan|text|Pelanggan umum;Warung Bu Tini', 'alasan' => 'Alasan|text|Kemasan bocor;Salah barang', 'ganti' => 'Ganti dengan|pilih:Uang/Barang sama/Barang lain'],
            'lines' => $lines, 'labels' => ['posted' => 'Selesai'],
        ],
        'tutup-kasir' => [
            'prefix' => 'TKS', 'title' => 'Tutup kasir', 'one' => 'penutupan kasir', 'party' => 'kasir', 'total' => 'dihitung', 'flow' => 'direct',
            'about' => 'Menghitung uang di laci dan mencocokkannya dengan penjualan.',
            'fields' => ['kasir' => 'Kasir|data:karyawan', 'mesin' => 'Mesin|data:mesin-kasir', 'catatan' => 'Catatan?|text'],
            'lines' => ['Hitung uang', ['cara' => "Cara bayar|$cash", 'sistem' => 'Menurut sistem|money|7840000;9115000;3525000', 'dihitung' => 'Dihitung|money|7840000;9115000;3525000']],
            'labels' => ['posted' => 'Ditutup'],
        ],
    ],
];
