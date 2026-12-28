<?php

return [
    'title' => 'Rekrutmen', 'icon' => 'user-search', 'color' => 'bg-modul-biru', 'order' => 170,
    'about' => 'Mencari dan menyiapkan karyawan.',
    'masters' => [
        'kandidat' => [
            'title' => 'Bank kandidat', 'one' => 'kandidat', 'about' => 'Semua orang yang pernah melamar.', 'prefix' => 'KDT',
            'name' => 'Nama lengkap|text|Sinta Manurung;Bayu Hutagalung;Ayu Lestari;Reza Nasution',
            'fields' => ['posisi' => 'Melamar sebagai|text|Kasir;Staf gudang;Staf keuangan;Staf gudang', 'pengalaman' => 'Pengalaman|text|2 tahun;4 tahun;3 tahun;1 tahun', 'telepon' => 'Telepon|text|0812 6000 1188;0813 6100 2204', 'gaji' => 'Gaji diminta|money|3900000;4200000'],
        ],
    ],
    'records' => [
        'permintaan-karyawan' => [
            'prefix' => 'RQ', 'title' => 'Permintaan karyawan', 'one' => 'permintaan karyawan', 'party' => 'posisi',
            'about' => 'Kebutuhan orang baru dari tiap bagian.',
            'fields' => ['posisi' => 'Posisi|text|Staf gudang;Kasir;Staf keuangan', 'orang' => 'Jumlah orang|number|2;1', 'bagian' => 'Bagian|pilih:Gudang/Toko/Keuangan/Produksi/Armada', 'mulai' => 'Mulai kerja|date'],
            'lines' => ['Syarat', ['syarat' => 'Syarat|text|Pengalaman gudang 1 tahun;Bersedia giliran sore', 'wajib' => 'Wajib|pilih:Ya/Tidak', 'bobot' => 'Bobot (%)|number|60;40']],
            'labels' => ['approved' => 'Dibuka', 'posted' => 'Terisi'],
            'next' => ['lamaran', 'Tambah lamaran', 'Lowongan sudah dibuka. Catat lamaran yang masuk.'],
        ],
        'lamaran' => [
            'prefix' => 'LM', 'title' => 'Lamaran', 'one' => 'lamaran', 'party' => 'kandidat',
            'about' => 'Lamaran yang masuk dan penilaiannya.',
            'fields' => ['kandidat' => 'Kandidat|data:kandidat', 'posisi' => 'Posisi|text|Staf gudang;Kasir', 'wawancara' => 'Wawancara|datetime'],
            'lines' => ['Penilaian', ['dinilai' => 'Yang dinilai|text|Pengalaman;Uji hitung;Wawancara', 'bobot' => 'Bobot (%)|number|40;30;30', 'nilai' => 'Nilai|number|95;90;88']],
            'labels' => ['submitted' => 'Baru', 'approved' => 'Lolos', 'rejected' => 'Tidak lanjut'],
            'next' => ['penawaran-kerja', 'Kirim penawaran', 'Kandidat lolos. Kirim surat penawaran.'],
        ],
        'penawaran-kerja' => [
            'prefix' => 'OL', 'title' => 'Penawaran kerja', 'one' => 'penawaran kerja', 'party' => 'kandidat', 'total' => 'nilai',
            'about' => 'Surat penawaran untuk kandidat yang lolos.',
            'fields' => ['kandidat' => 'Kandidat|data:kandidat', 'posisi' => 'Posisi|text|Staf gudang;Kasir', 'mulai' => 'Mulai kerja|date', 'batas_jawab' => 'Batas jawab|date'],
            'lines' => ['Gaji dan tunjangan', ['komponen' => 'Komponen|text|Gaji pokok;Uang makan;Uang transport', 'nilai' => 'Per bulan|money|3850000;520000;300000']],
            'labels' => ['approved' => 'Menunggu jawaban', 'posted' => 'Diterima'],
        ],
        'pelatihan' => [
            'prefix' => 'PL', 'title' => 'Pelatihan', 'one' => 'pelatihan', 'party' => 'pelatihan',
            'about' => 'Kelas untuk karyawan baru dan lama.',
            'fields' => ['pelatihan' => 'Pelatihan|text|Keselamatan forklift;Melayani pelanggan', 'pengajar' => 'Pengajar|text|PT Aman Kerja Medan;Rina Siregar', 'tempat' => 'Tempat|text|Gudang utama;Ruang rapat', 'waktu' => 'Waktu|datetime'],
            'lines' => ['Peserta', ['karyawan' => 'Peserta|data:karyawan', 'hasil' => 'Hasil|pilih:Belum/Lulus/Ulang']],
            'labels' => ['approved' => 'Dijadwalkan'],
        ],
    ],
];
