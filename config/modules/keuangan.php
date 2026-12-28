<?php

$bank = 'pilih:BCA Operasional/Mandiri Penjualan/BRI Gaji/Kas kecil';

return [
    'title' => 'Keuangan', 'icon' => 'building-bank', 'color' => 'bg-modul-biru', 'order' => 40, 'pinned' => true,
    'about' => 'Tagihan, pembayaran, jurnal, dan laporan.',
    'links' => [
        ['Jurnal', 'journals', 'journals.view', 'jurnal*'],
        ['Neraca saldo', 'trial-balance', 'journals.view', 'neraca-saldo'],
        ['Pemeriksaan data', 'integrity', 'journals.view', 'pemeriksaan-data'],
    ],
    'records' => [
        'tagihan-pemasok' => [
            'prefix' => 'BILL', 'title' => 'Tagihan pemasok', 'one' => 'tagihan pemasok', 'party' => 'pemasok', 'total' => 'nilai',
            'about' => 'Tagihan yang harus dibayar ke pemasok.',
            'fields' => ['pemasok' => 'Pemasok|vendor', 'nomor_faktur' => 'Nomor faktur pemasok|text|FK-2026-1182;INV/GDM/0921', 'jatuh_tempo' => 'Jatuh tempo|date'],
            'lines' => ['Yang ditagih', ['uraian' => 'Uraian|text|Biji kopi 240 kg;Gula aren 40 dus;Ongkos kirim', 'nilai' => 'Nilai|money|16320000;19200000;450000']],
            'labels' => ['approved' => 'Belum dibayar', 'posted' => 'Lunas'],
            'next' => ['pembayaran', 'Bayar', 'Bayar sebelum jatuh tempo.'],
        ],
        'pembayaran' => [
            'prefix' => 'PAY', 'title' => 'Pembayaran', 'one' => 'pembayaran', 'party' => 'pemasok', 'total' => 'nilai',
            'about' => 'Uang keluar ke pemasok.',
            'fields' => ['pemasok' => 'Pemasok|vendor', 'rekening' => "Dari rekening|$bank", 'catatan' => 'Catatan?|text'],
            'lines' => ['Tagihan yang dibayar', ['uraian' => 'Uraian|text|Pelunasan tagihan;Uang muka', 'nilai' => 'Nilai|money|16320000;19200000']],
            'labels' => ['posted' => 'Dibayar'],
        ],
        'uang-masuk' => [
            'prefix' => 'RCV', 'title' => 'Uang masuk', 'one' => 'uang masuk', 'party' => 'pelanggan', 'total' => 'nilai', 'flow' => 'direct',
            'about' => 'Pembayaran yang diterima dari pelanggan.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'rekening' => "Ke rekening|$bank", 'catatan' => 'Catatan?|text'],
            'lines' => ['Faktur yang dibayar', ['uraian' => 'Uraian|text|Pelunasan faktur;Cicilan pertama', 'nilai' => 'Nilai|money|7425000;18516000']],
            'labels' => ['posted' => 'Diterima'],
        ],
    ],
];
