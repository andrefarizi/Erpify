<?php

return [
    'title' => 'Kualitas', 'icon' => 'shield-check', 'color' => 'bg-modul-hijau', 'order' => 110,
    'about' => 'Memastikan barang memenuhi standar.',
    'masters' => [
        'standar-mutu' => [
            'title' => 'Standar mutu', 'one' => 'standar mutu', 'about' => 'Batas yang dipakai saat memeriksa barang.', 'prefix' => 'STD',
            'name' => 'Nama standar|text|Kopi bubuk kemasan;Biji kopi mentah;Gula aren;Beras;Teh kering',
            'fields' => ['dipakai' => 'Dipakai untuk|pilih:Barang masuk/Barang jadi', 'contoh' => 'Jumlah contoh|text|5 pcs per lot;2 kg per lot', 'batas' => 'Batas|area|Berat 247 sampai 255 g, kadar air paling tinggi 5%'],
        ],
    ],
    'records' => [
        'pemeriksaan' => [
            'prefix' => 'QC', 'title' => 'Pemeriksaan mutu', 'one' => 'pemeriksaan', 'party' => 'produk',
            'about' => 'Pemeriksaan barang yang datang dan barang hasil produksi.',
            'fields' => ['produk' => 'Produk|product', 'lot' => 'Nomor lot|text|LOT-261227-A;LOT-261226-B', 'standar' => 'Standar|data:standar-mutu', 'pemeriksa' => 'Pemeriksa|data:karyawan'],
            'lines' => ['Titik periksa', ['titik' => 'Yang diperiksa|text|Berat bersih;Segel kemasan;Kadar air', 'batas' => 'Batas|text|247 sampai 255 g;Tidak bocor;Paling tinggi 5%', 'hasil' => 'Hasil|text|251 g;0 bocor;4,2%', 'nilai' => 'Nilai|pilih:Lolos/Tidak lolos']],
            'labels' => ['approved' => 'Diperiksa'],
            'next' => ['ketidaksesuaian', 'Catat temuan', 'Kalau ada yang tidak lolos, catat sebagai temuan.'],
        ],
        'ketidaksesuaian' => [
            'prefix' => 'NC', 'title' => 'Ketidaksesuaian', 'one' => 'temuan', 'party' => 'produk', 'total' => 'nilai',
            'about' => 'Barang yang tidak memenuhi standar dan keputusan untuk barang itu.',
            'fields' => ['produk' => 'Produk|product', 'masalah' => 'Masalah|text|Kemasan bocor;Kadar air tinggi;Label miring', 'tingkat' => 'Tingkat|pilih:Ringan/Sedang/Berat', 'batas' => 'Selesaikan sebelum|date'],
            'lines' => ['Keputusan', ['keputusan' => 'Keputusan|pilih:Dimusnahkan/Kemas ulang/Retur ke pemasok/Dijual diskon', 'jumlah' => 'Jumlah|number|12;40', 'nilai' => 'Nilai kerugian|money|279840;96000']],
            'labels' => ['approved' => 'Ditangani'],
            'next' => ['tindakan-perbaikan', 'Buat tindakan perbaikan', 'Cari penyebabnya supaya tidak terulang.'],
        ],
        'tindakan-perbaikan' => [
            'prefix' => 'CA', 'title' => 'Tindakan perbaikan', 'one' => 'tindakan perbaikan', 'party' => 'masalah',
            'about' => 'Langkah untuk menghilangkan penyebab masalah.',
            'fields' => ['masalah' => 'Masalah|text|Kemasan bocor;Kadar air tinggi', 'penyebab' => 'Penyebab|text|Mesin segel kurang panas;Karung terbuka saat dikirim', 'penanggung_jawab' => 'Penanggung jawab|data:karyawan', 'batas' => 'Batas|date'],
            'lines' => ['Langkah', ['langkah' => 'Langkah|text|Atur suhu mesin segel;Periksa 20 contoh', 'petugas' => 'Petugas|data:karyawan', 'batas' => 'Batas|date']],
            'labels' => ['approved' => 'Berjalan'],
        ],
        'penarikan' => [
            'prefix' => 'RC', 'title' => 'Penarikan produk', 'one' => 'penarikan', 'party' => 'produk',
            'about' => 'Menarik kembali barang yang sudah sampai ke pelanggan.',
            'fields' => ['produk' => 'Produk|product', 'lot' => 'Nomor lot|text|LOT-261215-B', 'alasan' => 'Alasan|text|Kemasan bocor;Tutup longgar'],
            'lines' => ['Pelanggan yang menerima', ['pelanggan' => 'Pelanggan|customer', 'dikirim' => 'Dikirim|number|60;96', 'kembali' => 'Kembali|number|60;72']],
            'labels' => ['approved' => 'Berjalan'],
        ],
    ],
];
