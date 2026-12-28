<?php

return [
    'title' => 'Pemasaran', 'icon' => 'speakerphone', 'color' => 'bg-modul-oranye', 'order' => 160,
    'about' => 'Kampanye, kunjungan sales, dan poin pelanggan.',
    'masters' => [
        'segmen' => [
            'title' => 'Segmen pelanggan', 'one' => 'segmen', 'about' => 'Kelompok pelanggan untuk harga dan promo yang tepat.', 'prefix' => 'SGM',
            'name' => 'Nama segmen|text|Pelanggan setia;Hampir pergi;Grosir besar;Kedai kopi',
            'fields' => ['syarat' => 'Syarat|text|Belanja tiap bulan selama 6 bulan;Tidak belanja 60 hari;Belanja di atas Rp50 juta', 'jumlah' => 'Jumlah pelanggan|number|64;12;18;22'],
        ],
    ],
    'records' => [
        'anggaran-promosi' => [
            'prefix' => 'AM', 'title' => 'Anggaran promosi', 'one' => 'anggaran promosi', 'party' => 'kegiatan', 'total' => 'nilai',
            'about' => 'Rencana biaya promosi.',
            'fields' => ['kegiatan' => 'Kegiatan|text|Paket akhir tahun;Kopi untuk kantor;Pameran UMKM Medan', 'target' => 'Target penjualan|money|180000000;60000000', 'mulai' => 'Mulai|date', 'selesai' => 'Selesai|date'],
            'lines' => ['Rencana biaya', ['uraian' => 'Biaya|text|Pesan WhatsApp;Kemasan paket;Cetak poster', 'nilai' => 'Nilai|money|1000000;5000000;1000000']],
            'next' => ['kampanye', 'Buat kampanye', 'Anggaran disetujui. Susun kampanyenya.'],
        ],
        'kampanye' => [
            'prefix' => 'KP', 'title' => 'Kampanye', 'one' => 'kampanye', 'party' => 'kegiatan',
            'about' => 'Pesan promosi lewat WhatsApp, email, dan toko.',
            'fields' => ['kegiatan' => 'Nama kampanye|text|Paket akhir tahun;Kopi untuk kantor', 'segmen' => 'Segmen|data:segmen', 'lewat' => 'Lewat|pilih:WhatsApp/Email/Toko', 'kirim' => 'Kirim pada|datetime'],
            'lines' => ['Pesan', ['pesan' => 'Isi pesan|text|Paket kopi dan gula hemat 15%;Pengingat, tinggal 3 hari', 'penerima' => 'Penerima|number|1240;360']],
            'labels' => ['approved' => 'Berjalan'],
        ],
        'kunjungan-sales' => [
            'prefix' => 'KS', 'title' => 'Kunjungan sales', 'one' => 'kunjungan sales', 'party' => 'pelanggan', 'flow' => 'direct',
            'about' => 'Hasil kunjungan sales ke toko.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'tujuan' => 'Tujuan|text|Tawarkan paket akhir tahun;Tagih faktur', 'sales' => 'Sales|data:karyawan', 'waktu' => 'Waktu|datetime'],
            'lines' => ['Yang dicatat', ['catatan' => 'Yang dicatat|text|Stok kopi di rak;Harga pesaing', 'hasil' => 'Hasil|text|6 pcs, hampir habis;Rp33.500']],
            'labels' => ['posted' => 'Selesai'],
        ],
        'penukaran-poin' => [
            'prefix' => 'PN', 'title' => 'Penukaran poin', 'one' => 'penukaran poin', 'party' => 'pelanggan',
            'about' => 'Poin belanja yang ditukar dengan hadiah.',
            'fields' => ['pelanggan' => 'Pelanggan|customer', 'poin' => 'Poin tersedia|number|3040;285'],
            'lines' => ['Hadiah', ['hadiah' => 'Hadiah|text|Kipas angin berdiri;Potongan Rp50.000', 'jumlah' => 'Jumlah|number|1;1', 'poin' => 'Poin|number|1800;200']],
            'labels' => ['approved' => 'Disiapkan', 'posted' => 'Diterima'],
        ],
    ],
];
