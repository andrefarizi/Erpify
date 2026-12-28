<?php

return [
    'title' => 'SDM dan gaji', 'icon' => 'users', 'color' => 'bg-modul-oranye', 'order' => 50, 'pinned' => true,
    'about' => 'Karyawan, cuti, klaim, dan gaji.',
    'masters' => [
        'karyawan' => [
            'title' => 'Karyawan', 'one' => 'karyawan', 'about' => 'Semua orang yang bekerja di perusahaan.', 'prefix' => 'KRY', 'code_label' => 'NIK',
            'name' => 'Nama lengkap|text|Putri Harahap;Lestari Ginting;Joko Santoso;Rudi Tarigan;Dimas Prakoso;Andi Wijaya;Bona Sitorus;Maria Simbolon',
            'fields' => [
                'jabatan' => 'Jabatan|text|Kasir;Staf layanan;Pengemudi;Teknisi;Operator sangrai;Kepala produksi;Pengemudi;Staf SDM',
                'bagian' => 'Bagian|pilih:Gudang/Toko/Produksi/Armada/Keuangan/SDM/Penjualan',
                'mulai' => 'Mulai kerja|date', 'telepon' => 'Telepon|text|0812 6000 1188;0813 7000 2211',
            ],
        ],
    ],
    'records' => [
        'cuti' => [
            'prefix' => 'CT', 'title' => 'Cuti dan izin', 'one' => 'cuti', 'party' => 'karyawan',
            'about' => 'Permohonan cuti, izin, dan sakit.',
            'fields' => ['karyawan' => 'Karyawan|data:karyawan', 'jenis' => 'Jenis|pilih:Cuti tahunan/Sakit/Izin', 'pengganti' => 'Pengganti|data:karyawan'],
            'lines' => ['Hari yang diambil', ['hari' => 'Tanggal|date', 'keterangan' => 'Keterangan|text|Sehari penuh;Setengah hari']],
        ],
        'klaim' => [
            'prefix' => 'CL', 'title' => 'Klaim biaya', 'menu' => 'Klaim', 'one' => 'klaim', 'party' => 'karyawan', 'total' => 'nilai',
            'about' => 'Uang pribadi karyawan yang dipakai untuk pekerjaan.',
            'fields' => ['karyawan' => 'Karyawan|data:karyawan', 'keperluan' => 'Keperluan|text|Kunjungan ke Siantar;Beli alat tulis'],
            'lines' => ['Rincian biaya', ['uraian' => 'Uraian|text|Bensin;Makan siang;Tol', 'hari' => 'Tanggal|date', 'nilai' => 'Nilai|money|250000;85000;64000']],
            'labels' => ['posted' => 'Dibayar'],
        ],
        'penggajian' => [
            'prefix' => 'PYR', 'title' => 'Penggajian', 'one' => 'penggajian', 'party' => 'periode', 'total' => 'gaji+tunjangan-potongan',
            'about' => 'Gaji semua karyawan dalam satu periode.',
            'fields' => ['periode' => 'Periode|text|Agustus 2026;September 2026;Oktober 2026;November 2026;Desember 2026', 'bayar_pada' => 'Dibayar pada|date'],
            'lines' => ['Karyawan', ['karyawan' => 'Karyawan|data:karyawan', 'gaji' => 'Gaji pokok|money|3900000;4300000;4600000', 'tunjangan' => 'Tunjangan|money|820000;820000;1100000', 'potongan' => 'Potongan|money|156000;172000;184000']],
            'labels' => ['posted' => 'Dibayar'],
        ],
    ],
];
