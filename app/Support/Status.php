<?php

namespace App\Support;

/** Warna label status. Tulisan yang tidak ada di sini memakai warna status dokumennya. */
final class Status
{
    private const CORE = ['draft' => 'abu', 'submitted' => 'kuning', 'approved' => 'hijau', 'rejected' => 'merah', 'posted' => 'biru', 'void' => 'pudar'];

    private const TONES = [
        'merah' => [
            'Kalah', 'Ditolak pelanggan', 'Tidak lolos', 'Berat', 'Rusak', 'Berhenti kerja', 'Terlewat', 'Terlambat', 'Telat',
        ],
        'kuning' => [
            'Menunggu jawaban', 'Menunggu diambil', 'Dalam perjalanan', 'Menunggu diperiksa', 'Negosiasi', 'Menunggu persetujuan', 'Lewat batas kredit',
            'Belum dibayar', 'Dibayar sebagian', 'Menunggu barang', 'Terjadwal', 'Piutang', 'Perlu dicatat', 'Pilih pasangan', 'Beda jumlah', 'Giro belum cair',
            'Belum dinilai', 'Diperiksa', 'Ditangani', 'Sedang', 'Sebagian', 'Diservis', 'Diproses', 'Baru', 'Penting', 'Belum mulai', 'Menunggu pelanggan',
            'Terbuka', 'Di lokasi', 'Nanti', 'Disiapkan', 'Dinilai', 'Ulang', 'Hampir habis', 'Menunggu tanda tangan', 'Perlu dibalas', 'Undangan terkirim',
            'Perlu dijawab', 'Sedang diantar',
        ],
        'hijau' => [
            'Diterima pelanggan', 'Sebagian dikirim', 'Berjalan', 'Buka', 'Siap dibayar', 'Hadir', 'Lolos', 'Di jalan', 'Menuju', 'Dikerjakan', 'Siap', 'Wawancara',
            'Dibuka', 'Diurus', 'Siap dikirim', 'Dibagikan',
        ],
        'biru' => [
            'Diterima', 'Sudah dipesan', 'Terpilih', 'Diposting', 'Dikirim', 'Terkirim', 'Lunas', 'Cocok', 'Terbayar', 'Masuk', 'Cuti', 'Dibayar', 'Kembali',
            'Diganti', 'Terisi', 'Lulus', 'Perangkat ini', 'Akan dibayar', 'Aktif',
        ],
        'abu' => [
            'Lewat waktu', 'Nonaktif', 'Belum', 'Ringan', 'Dihubungi', 'Biasa', 'Disimpan', 'Tidak lanjut',
        ],
    ];

    private const CLASSES = [
        'abu' => 'bg-abu-100 text-abu-600', 'pudar' => 'bg-abu-100 text-abu-500', 'kuning' => 'bg-kuning-50 text-kuning-700',
        'hijau' => 'bg-hijau-50 text-hijau-700', 'biru' => 'bg-brand-50 text-brand-600', 'merah' => 'bg-merah-50 text-merah-700',
    ];

    public static function classes(string $label, ?string $status = null): string
    {
        foreach (self::TONES as $tone => $labels) {
            if (in_array($label, $labels, true) || ($tone === 'merah' && str_starts_with($label, 'Lewat ') && $label !== 'Lewat batas kredit')) {
                return self::CLASSES[$tone];
            }
        }

        return self::CLASSES[self::CORE[$status] ?? 'abu'];
    }
}
