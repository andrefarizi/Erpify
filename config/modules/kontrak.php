<?php

return [
    'title' => 'Kontrak dan surat', 'icon' => 'file-certificate', 'color' => 'bg-modul-abu', 'order' => 180,
    'about' => 'Kontrak, perizinan, surat, dan notulen.',
    'masters' => [
        'perizinan' => [
            'title' => 'Perizinan', 'one' => 'izin', 'about' => 'Izin usaha dan sertifikat beserta masa berlakunya.', 'prefix' => 'IZN',
            'name' => 'Nama izin|text|Nomor Induk Berusaha;Izin edar kopi bubuk;Sertifikat halal;Tanda daftar gudang utama',
            'fields' => ['nomor' => 'Nomor izin|text|0220101234567;P-IRT 2101275010188-27', 'penerbit' => 'Penerbit|text|Kementerian Investasi;Dinas Kesehatan;BPJPH;Dinas Perdagangan', 'sampai' => 'Berlaku sampai?|date'],
        ],
    ],
    'records' => [
        'kontrak' => [
            'prefix' => 'KR', 'title' => 'Kontrak', 'one' => 'kontrak', 'party' => 'pihak',
            'about' => 'Perjanjian dengan pemasok, pelanggan, dan pemilik tempat.',
            'fields' => ['pihak' => 'Pihak kedua|text|CV Kopi Sidikalang;PT Pelabuhan Jaya', 'tentang' => 'Tentang|text|Pasokan biji kopi 2027;Sewa Gudang Belawan', 'mulai' => 'Mulai|date', 'berakhir' => 'Berakhir|date'],
            'lines' => ['Isi penting', ['isi' => 'Isi|text|Harga tetap Rp68.000 per kg;Bayar 30 hari setelah terima', 'kewajiban' => 'Kewajiban|pilih:Pihak pertama/Pihak kedua']],
            'labels' => ['approved' => 'Menunggu tanda tangan', 'posted' => 'Aktif'],
        ],
        'surat-masuk' => [
            'prefix' => 'SM', 'title' => 'Surat masuk', 'one' => 'surat masuk', 'party' => 'pengirim',
            'about' => 'Surat dari luar dan siapa yang mengurusnya.',
            'fields' => ['pengirim' => 'Pengirim|text|Dinas Koperasi Kota Medan;BPS Kota Medan', 'perihal' => 'Perihal|text|Undangan pameran UMKM;Permintaan data usaha', 'nomor_surat' => 'Nomor surat|text|518/1204/DK/2026;B-771/BPS/2026', 'balas' => 'Balas sebelum?|date'],
            'lines' => ['Tugas', ['tugas' => 'Tugas|text|Baca dan putuskan;Tulis surat balasan', 'petugas' => 'Petugas|data:karyawan', 'batas' => 'Batas|date']],
            'labels' => ['approved' => 'Diurus'],
            'next' => ['surat-keluar', 'Tulis balasan', 'Balas sebelum batas waktunya.'],
        ],
        'surat-keluar' => [
            'prefix' => 'SL', 'title' => 'Surat keluar', 'one' => 'surat keluar', 'party' => 'tujuan',
            'about' => 'Surat resmi dengan nomor dan tanda tangan.',
            'fields' => ['tujuan' => 'Tujuan|text|Bank Mandiri;Dinas Koperasi Kota Medan', 'perihal' => 'Perihal|text|Permohonan rekening koran;Jawaban undangan', 'penanda_tangan' => 'Penanda tangan|user', 'lewat' => 'Lewat|pilih:Email/Kurir/Diantar'],
            'lines' => ['Isi surat', ['isi' => 'Isi|text|Surat permohonan;Salinan KTP', 'halaman' => 'Halaman|number|1;1']],
            'labels' => ['approved' => 'Siap dikirim', 'posted' => 'Terkirim'],
        ],
        'notulen' => [
            'prefix' => 'NT', 'title' => 'Notulen rapat', 'one' => 'notulen', 'party' => 'rapat', 'flow' => 'direct',
            'about' => 'Keputusan rapat dan siapa yang mengerjakan.',
            'fields' => ['rapat' => 'Rapat|text|Rencana produksi pekan 1;Evaluasi pengiriman', 'pemimpin' => 'Dipimpin|data:karyawan', 'waktu' => 'Waktu|datetime'],
            'lines' => ['Keputusan dan tugas', ['keputusan' => 'Keputusan|text|Tambah 1 giliran sangrai;Pesan 500 kg biji kopi', 'petugas' => 'Petugas|data:karyawan', 'batas' => 'Batas|date']],
            'labels' => ['posted' => 'Dibagikan'],
        ],
    ],
];
