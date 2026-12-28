<?php

return [
    'title' => 'Armada', 'icon' => 'truck', 'color' => 'bg-modul-biru', 'order' => 120,
    'about' => 'Kendaraan, rute, dan biaya di jalan.',
    'masters' => [
        'kendaraan' => [
            'title' => 'Kendaraan', 'one' => 'kendaraan', 'about' => 'Semua kendaraan operasional beserta suratnya.', 'prefix' => 'KDR',
            'name' => 'Nomor polisi|text|BK 8123 XL;BK 8207 MD;BK 1442 ACE;BK 8331 LN',
            'fields' => ['tipe' => 'Merek dan tipe|text|Mitsubishi Colt Diesel;Isuzu Traga;Suzuki Carry;Hino Dutro', 'daya_angkut' => 'Daya angkut (kg)|number|4000;2200;950;5500', 'stnk' => 'STNK sampai|date', 'servis' => 'Servis berikutnya (km)|number|45000;32500;61000;88000'],
        ],
    ],
    'records' => [
        'rencana-muat' => [
            'prefix' => 'RM', 'title' => 'Rencana muat', 'one' => 'rencana muat', 'party' => 'rute',
            'about' => 'Pembagian kiriman ke kendaraan dan urutan kirimnya.',
            'fields' => ['rute' => 'Rute|text|Medan Kota;Binjai;Pematangsiantar;Belawan', 'kendaraan' => 'Kendaraan|data:kendaraan', 'pengemudi' => 'Pengemudi|data:karyawan', 'berangkat' => 'Berangkat|datetime'],
            'lines' => ['Titik kirim', ['pelanggan' => 'Pelanggan|customer', 'dus' => 'Dus|number|42;12;96', 'berat' => 'Berat (kg)|number|504;144;1152']],
            'labels' => ['approved' => 'Di jalan'],
        ],
        'bbm' => [
            'prefix' => 'BM', 'title' => 'Pengisian BBM', 'one' => 'pengisian BBM', 'party' => 'kendaraan', 'total' => 'liter*harga',
            'about' => 'Struk BBM tiap kendaraan, diganti setelah disetujui.',
            'fields' => ['kendaraan' => 'Kendaraan|data:kendaraan', 'pengemudi' => 'Pengemudi|data:karyawan', 'odometer' => 'Odometer (km)|number|42318;31870', 'spbu' => 'SPBU|text|14.201.101 Jl. Gatot Subroto'],
            'lines' => ['Bahan bakar', ['bahan_bakar' => 'Bahan bakar|pilih:Solar/Pertalite', 'liter' => 'Liter|number|60;30', 'harga' => 'Harga per liter|money|6800;10000']],
            'labels' => ['posted' => 'Diganti'],
        ],
        'servis' => [
            'prefix' => 'SV', 'title' => 'Servis kendaraan', 'one' => 'servis', 'party' => 'kendaraan', 'total' => 'jumlah*harga',
            'about' => 'Perawatan berkala dan perbaikan di bengkel.',
            'fields' => ['kendaraan' => 'Kendaraan|data:kendaraan', 'bengkel' => 'Bengkel|text|Bengkel Maju Motor;Isuzu Astra Medan', 'odometer' => 'Odometer (km)|number|60140;32500', 'selesai' => 'Perkiraan selesai|date'],
            'lines' => ['Pekerjaan', ['pekerjaan' => 'Pekerjaan|text|Oli mesin;Saringan oli dan udara;Jasa servis', 'jumlah' => 'Jumlah|number|4;1;1', 'harga' => 'Harga|money|95000;280000;450000']],
            'labels' => ['approved' => 'Dikerjakan'],
        ],
        'insiden' => [
            'prefix' => 'IK', 'title' => 'Laporan insiden', 'one' => 'laporan insiden', 'party' => 'kejadian', 'total' => 'biaya',
            'about' => 'Kecelakaan, kerusakan, atau kehilangan di jalan.',
            'fields' => ['kejadian' => 'Kejadian|text|Terserempet di Simpang Pos;Ban pecah di tol', 'kendaraan' => 'Kendaraan|data:kendaraan', 'pengemudi' => 'Pengemudi|data:karyawan', 'tingkat' => 'Tingkat|pilih:Ringan/Sedang/Berat'],
            'lines' => ['Kerusakan', ['kerusakan' => 'Kerusakan|text|Pintu kiri penyok;Lampu sein kiri', 'ditanggung' => 'Ditanggung|pilih:Asuransi/Perusahaan', 'biaya' => 'Biaya|money|1900000;450000']],
            'labels' => ['approved' => 'Diproses'],
        ],
    ],
];
