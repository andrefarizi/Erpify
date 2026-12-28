<?php

return [
    'title' => 'Layanan pelanggan', 'icon' => 'headset', 'color' => 'bg-modul-merah-muda', 'order' => 150,
    'about' => 'Keluhan, garansi, dan kunjungan teknisi.',
    'masters' => [
        'paket-layanan' => [
            'title' => 'Paket layanan', 'one' => 'paket layanan', 'about' => 'Janji waktu jawab dan perbaikan untuk pelanggan.', 'prefix' => 'PLN',
            'name' => 'Nama paket|text|Utama;Standar;Dasar',
            'fields' => ['jawab' => 'Jawab dalam|text|30 menit;2 jam;1 hari', 'selesai' => 'Selesai dalam|text|4 jam;1 hari;3 hari', 'biaya' => 'Biaya per bulan|money|450000;150000;0'],
        ],
    ],
    'records' => [
        'tiket' => [
            'prefix' => 'TK', 'title' => 'Tiket', 'one' => 'tiket', 'party' => 'pelanggan',
            'about' => 'Keluhan dan permintaan pelanggan dari berbagai saluran.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'masalah' => 'Masalah|text|Mesin giling macet;Kiriman kurang 2 dus;Minta faktur ulang', 'saluran' => 'Saluran|pilih:WhatsApp/Telepon/Email/Portal', 'petugas' => 'Ditangani|data:karyawan'],
            'lines' => ['Percakapan', ['pesan' => 'Pesan|text|Mesin berhenti sejak pagi;Mohon kirim foto lampu indikator', 'oleh' => 'Oleh|text|Pelanggan;Staf layanan']],
            'labels' => ['submitted' => 'Terbuka', 'approved' => 'Dikerjakan'],
            'next' => ['kunjungan-teknisi', 'Jadwalkan teknisi', 'Kalau tidak selesai lewat telepon, kirim teknisi.'],
        ],
        'klaim-garansi' => [
            'prefix' => 'KG', 'title' => 'Klaim garansi', 'one' => 'klaim garansi', 'party' => 'pelanggan', 'total' => 'biaya',
            'about' => 'Barang bergaransi yang rusak dan penggantinya.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'barang' => 'Barang|text|Mesin giling kopi 60 mm;Timbangan digital', 'nomor_seri' => 'Nomor seri|text|GK60-24-01188;TD-22-0419', 'dibeli' => 'Dibeli pada|date'],
            'lines' => ['Kerusakan', ['kerusakan' => 'Kerusakan|text|Dinamo terbakar;Jasa pasang', 'tanggungan' => 'Tanggungan|pilih:Garansi pabrik/Perusahaan/Pelanggan', 'biaya' => 'Biaya|money|1150000;200000']],
        ],
        'kunjungan-teknisi' => [
            'prefix' => 'KT', 'title' => 'Kunjungan teknisi', 'one' => 'kunjungan teknisi', 'party' => 'pelanggan',
            'about' => 'Jadwal teknisi datang ke tempat pelanggan.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'petugas' => 'Teknisi|data:karyawan', 'jadwal' => 'Jadwal|datetime', 'alamat' => 'Alamat|text|Jl. Sisingamangaraja 44;Jl. Setia Budi 12'],
            'lines' => ['Pekerjaan', ['pekerjaan' => 'Pekerjaan|text|Buka mesin dan bersihkan;Ganti dinamo;Uji coba bersama pelanggan', 'menit' => 'Menit|number|20;60;15']],
            'labels' => ['approved' => 'Dijadwalkan'],
        ],
        'pengembalian-dana' => [
            'prefix' => 'RD', 'title' => 'Pengembalian dana', 'one' => 'pengembalian dana', 'party' => 'pelanggan', 'total' => 'jumlah*harga',
            'about' => 'Uang yang dikembalikan ke pelanggan.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'alasan' => 'Alasan|text|Kiriman kurang 2 dus;Salah harga', 'cara' => 'Cara|pilih:Potong faktur/Transfer bank/Tunai'],
            'lines' => ['Barang', ['barang' => 'Barang|product', 'jumlah' => 'Jumlah|number|2;1', 'harga' => 'Harga|money|480000;185000']],
            'labels' => ['posted' => 'Dibayar'],
        ],
    ],
];
