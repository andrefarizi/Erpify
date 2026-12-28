<?php

return [
    'title' => 'Pemeliharaan', 'icon' => 'tool', 'color' => 'bg-modul-hijau', 'order' => 130,
    'about' => 'Merawat mesin dan alat.',
    'masters' => [
        'peralatan' => [
            'title' => 'Peralatan', 'one' => 'peralatan', 'about' => 'Mesin dan alat yang perlu dirawat.', 'prefix' => 'ALT',
            'name' => 'Nama|text|Mesin sangrai 15 kg;Mesin giling industri;Mesin segel;Forklift Toyota;Genset 20 kVA',
            'fields' => ['lokasi' => 'Lokasi|text|Rumah produksi;Rumah produksi;Rumah produksi;Gudang utama;Gudang utama', 'rawat' => 'Dirawat setiap|pilih:2 minggu/1 bulan/3 bulan/6 bulan', 'dibeli' => 'Dibeli|date'],
        ],
    ],
    'records' => [
        'laporan-kerusakan' => [
            'prefix' => 'WR', 'title' => 'Laporan kerusakan', 'one' => 'laporan kerusakan', 'party' => 'peralatan',
            'about' => 'Kerusakan yang dilaporkan karyawan dari tempat kerja.',
            'fields' => ['peralatan' => 'Peralatan|data:peralatan', 'mendesak' => 'Seberapa mendesak|pilih:Biasa/Penting/Berhenti kerja'],
            'lines' => ['Gejala', ['gejala' => 'Gejala|text|Tidak panas;Bunyi kasar', 'sejak' => 'Sejak|datetime']],
            'labels' => ['submitted' => 'Baru', 'approved' => 'Dikerjakan'],
            'next' => ['perintah-kerja', 'Tugaskan teknisi', 'Pilih teknisi dan beri batas waktu.'],
        ],
        'perintah-kerja' => [
            'prefix' => 'WO', 'title' => 'Perintah kerja', 'one' => 'perintah kerja', 'party' => 'peralatan',
            'about' => 'Tugas teknisi untuk memperbaiki atau merawat.',
            'fields' => ['peralatan' => 'Peralatan|data:peralatan', 'pekerjaan' => 'Pekerjaan|text|Ganti elemen pemanas;Bersihkan cerobong', 'teknisi' => 'Teknisi|data:karyawan', 'batas' => 'Batas|datetime'],
            'lines' => ['Langkah kerja', ['langkah' => 'Langkah|text|Matikan dan cabut listrik;Pasang suku cadang baru;Uji coba', 'menit' => 'Menit|number|5;60;15']],
            'labels' => ['approved' => 'Dikerjakan'],
            'next' => ['suku-cadang', 'Ambil suku cadang', 'Ambil suku cadang yang dibutuhkan dari gudang.'],
        ],
        'jadwal-perawatan' => [
            'prefix' => 'JP', 'title' => 'Jadwal perawatan', 'one' => 'jadwal perawatan', 'party' => 'peralatan',
            'about' => 'Perawatan berkala yang harus dikerjakan.',
            'fields' => ['peralatan' => 'Peralatan|data:peralatan', 'pekerjaan' => 'Pekerjaan|text|Bersihkan cerobong;Cek oli dan rem', 'setiap' => 'Setiap|pilih:1 minggu/2 minggu/1 bulan/3 bulan/6 bulan', 'berikutnya' => 'Berikutnya|date'],
            'lines' => ['Yang dikerjakan', ['langkah' => 'Langkah|text|Dinginkan mesin 1 jam;Sikat cerobong', 'menit' => 'Menit|number|60;30']],
            'labels' => ['approved' => 'Aktif', 'posted' => 'Berakhir'],
        ],
        'suku-cadang' => [
            'prefix' => 'SC', 'title' => 'Pemakaian suku cadang', 'one' => 'pemakaian suku cadang', 'party' => 'peralatan', 'total' => 'jumlah*harga', 'flow' => 'direct',
            'about' => 'Suku cadang yang dipakai untuk perbaikan.',
            'fields' => ['peralatan' => 'Peralatan|data:peralatan', 'gudang' => 'Dari gudang|warehouse', 'teknisi' => 'Diambil oleh|data:karyawan'],
            'lines' => ['Suku cadang', ['barang' => 'Suku cadang|text|Elemen pemanas 350 W;Pita teflon', 'jumlah' => 'Jumlah|number|1;2', 'harga' => 'Harga|money|285000;45000']],
            'labels' => ['posted' => 'Diambil'],
        ],
    ],
];
