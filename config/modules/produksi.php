<?php

return [
    'title' => 'Produksi', 'icon' => 'building-factory-2', 'color' => 'bg-modul-oranye', 'order' => 100,
    'about' => 'Mengolah bahan menjadi barang jadi.',
    'masters' => [
        'resep' => [
            'title' => 'Resep produk', 'one' => 'resep', 'about' => 'Bahan dan langkah untuk membuat satu produk.', 'prefix' => 'RSP',
            'name' => 'Produk jadi|text|Kopi Sidikalang 250 g;Kopi Sidikalang 1 kg;Teh Simalungun 100 g;Cokelat bubuk Karo 200 g',
            'fields' => ['hasil' => 'Hasil sekali buat (pcs)|number|200;60;300;150', 'lama' => 'Lama (jam)|number|3;3;2;4', 'biaya' => 'Biaya per pcs|money|23150;88400;9820;18300', 'bahan' => 'Bahan|area|Biji kopi 60 kg, kemasan 200 lembar, label 200 lembar'],
        ],
    ],
    'records' => [
        'rencana-produksi' => [
            'prefix' => 'RP', 'title' => 'Rencana produksi', 'one' => 'rencana produksi', 'party' => 'periode',
            'about' => 'Apa yang dibuat minggu ini, berdasarkan pesanan dan stok minimum.',
            'fields' => ['periode' => 'Periode|text|28 Des sampai 3 Jan;21 sampai 27 Des;14 sampai 20 Des', 'penanggung_jawab' => 'Penanggung jawab|data:karyawan'],
            'lines' => ['Produk yang dibuat', ['produk' => 'Produk|product', 'jumlah' => 'Jumlah|number|2400;600;900', 'mulai' => 'Mulai|date']],
            'next' => ['perintah-produksi', 'Buat perintah produksi', 'Rencana sudah disetujui. Buat perintah kerja untuk tiap produk.'],
        ],
        'perintah-produksi' => [
            'prefix' => 'MO', 'title' => 'Perintah produksi', 'one' => 'perintah produksi', 'party' => 'produk',
            'about' => 'Tugas membuat satu produk, dari bahan sampai barang jadi.',
            'fields' => ['produk' => 'Produk|product', 'jumlah' => 'Jumlah|number|800;200;300', 'pusat_kerja' => 'Pusat kerja|pilih:Sangrai dan kemas/Giling/Kemas teh', 'selesai' => 'Selesai sebelum|datetime'],
            'lines' => ['Langkah kerja', ['langkah' => 'Langkah|text|Timbang bahan;Sangrai;Kemas dan label', 'petugas' => 'Petugas|data:karyawan', 'menit' => 'Menit|number|30;160;170']],
            'labels' => ['approved' => 'Berjalan'],
            'next' => ['pemakaian-bahan', 'Ambil bahan', 'Ambil bahan dari gudang sebelum mulai bekerja.'],
        ],
        'pemakaian-bahan' => [
            'prefix' => 'MI', 'title' => 'Pemakaian bahan', 'one' => 'pemakaian bahan', 'party' => 'produk', 'total' => 'jumlah*harga', 'flow' => 'direct',
            'about' => 'Bahan yang diambil dari gudang untuk produksi.',
            'fields' => ['produk' => 'Untuk produk|product', 'gudang' => 'Dari gudang|warehouse', 'petugas' => 'Diambil oleh|data:karyawan'],
            'lines' => ['Bahan', ['bahan' => 'Bahan|text|Biji kopi Sidikalang (kg);Kemasan 250 g (lembar);Label 250 g (lembar)', 'jumlah' => 'Jumlah|number|243;806;800', 'harga' => 'Harga|money|68000;1850;450']],
            'labels' => ['posted' => 'Diambil'],
            'next' => ['hasil-produksi', 'Catat hasil', 'Setelah selesai, hitung barang jadi dan catat hasilnya.'],
        ],
        'hasil-produksi' => [
            'prefix' => 'FG', 'title' => 'Hasil produksi', 'one' => 'hasil produksi', 'party' => 'produk', 'total' => 'jumlah*biaya', 'flow' => 'direct',
            'about' => 'Barang jadi, beserta yang rusak.',
            'fields' => ['produk' => 'Produk|product', 'lot' => 'Nomor lot|text|LOT-261227-A;LOT-261226-B', 'kedaluwarsa' => 'Kedaluwarsa|date'],
            'lines' => ['Hasil', ['hasil' => 'Hasil|pilih:Bagus/Rusak', 'jumlah' => 'Jumlah|number|788;12', 'biaya' => 'Biaya per pcs|money|23320;0']],
            'labels' => ['posted' => 'Dicatat'],
            'next' => ['pemeriksaan', 'Periksa mutu', 'Barang harus lolos pemeriksaan sebelum dijual.'],
        ],
    ],
];
