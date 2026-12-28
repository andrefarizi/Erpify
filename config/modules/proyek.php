<?php

return [
    'title' => 'Proyek', 'icon' => 'briefcase', 'color' => 'bg-modul-kuning', 'order' => 140,
    'about' => 'Kemajuan dan biaya pekerjaan berbatas waktu.',
    'masters' => [
        'proyek' => [
            'title' => 'Daftar proyek', 'one' => 'proyek', 'about' => 'Pekerjaan untuk pelanggan dan pekerjaan sendiri.', 'prefix' => 'PRJ',
            'name' => 'Nama proyek|text|Gudang Belawan tahap 2;Kedai Kopi Lintong;Pasang rak Minimarket',
            'fields' => ['untuk' => 'Untuk|text|Internal;Kedai Kopi Lintong;Minimarket Simpang Pos', 'nilai' => 'Nilai kontrak|money|840000000;215000000;96000000', 'mulai' => 'Mulai|date', 'selesai' => 'Selesai|date'],
        ],
    ],
    'records' => [
        'anggaran-proyek' => [
            'prefix' => 'AP', 'title' => 'Anggaran proyek', 'one' => 'anggaran proyek', 'party' => 'proyek', 'total' => 'nilai',
            'about' => 'Rencana biaya tiap proyek.',
            'fields' => ['proyek' => 'Proyek|data:proyek', 'alasan' => 'Alasan perubahan?|text|Tambah instalasi air'],
            'lines' => ['Kelompok biaya', ['uraian' => 'Kelompok biaya|text|Bahan bangunan;Tenaga kerja;Peralatan', 'nilai' => 'Anggaran|money|72000000;58000000;30000000']],
            'next' => ['tagihan-termin', 'Tagih termin', 'Tagih pelanggan sesuai kemajuan pekerjaan.'],
        ],
        'lembar-waktu' => [
            'prefix' => 'LW', 'title' => 'Lembar waktu', 'one' => 'lembar waktu', 'party' => 'karyawan',
            'about' => 'Jam kerja tiap orang di tiap proyek.',
            'fields' => ['karyawan' => 'Karyawan|data:karyawan', 'pekan' => 'Pekan|text|22 sampai 27 Des;15 sampai 20 Des'],
            'lines' => ['Pekerjaan', ['proyek' => 'Proyek|data:proyek', 'pekerjaan' => 'Pekerjaan|text|Pasang meja bar;Angkut bahan', 'jam' => 'Jam|number|34;8']],
        ],
        'perubahan-pekerjaan' => [
            'prefix' => 'PP', 'title' => 'Perubahan pekerjaan', 'one' => 'perubahan pekerjaan', 'party' => 'proyek', 'total' => 'jumlah*harga',
            'about' => 'Tambahan atau pengurangan pekerjaan dari pelanggan.',
            'fields' => ['proyek' => 'Proyek|data:proyek', 'perubahan' => 'Perubahan|text|Tambah wastafel di bar;Ganti keramik dapur', 'diminta' => 'Diminta oleh|text|Ibu Ratna, pemilik', 'hari' => 'Tambahan waktu (hari)|number|3;1'],
            'lines' => ['Pekerjaan', ['pekerjaan' => 'Pekerjaan|text|Wastafel stainless;Upah pasang', 'jumlah' => 'Jumlah|number|1;4', 'harga' => 'Harga|money|3200000;350000']],
            'labels' => ['submitted' => 'Menunggu pelanggan'],
        ],
        'tagihan-termin' => [
            'prefix' => 'TT', 'title' => 'Tagihan termin', 'one' => 'tagihan termin', 'party' => 'proyek', 'total' => 'nilai',
            'about' => 'Penagihan proyek sesuai kemajuan pekerjaan.',
            'fields' => ['proyek' => 'Proyek|data:proyek', 'termin' => 'Termin|text|Termin 2 dari 3;Uang muka', 'jatuh_tempo' => 'Jatuh tempo|date'],
            'lines' => ['Yang ditagih', ['uraian' => 'Uraian|text|Kemajuan 70%;Uang muka 30%', 'nilai' => 'Nilai|money|86000000;64500000']],
            'labels' => ['approved' => 'Belum dibayar', 'posted' => 'Lunas'],
        ],
    ],
];
