# Erpify

ERP untuk perusahaan grosir. Satu aplikasi berisi 17 modul, dari pembelian dan gudang sampai kasir, gaji, produksi, dan kontrak. Dibuat dengan Laravel 13, PostgreSQL, dan Rust.

## Yang sudah jalan

- Masuk, pilih cabang, peran, dan hak akses per modul
- Pembelian lengkap: permintaan, pesanan, penerimaan barang, sampai stok dan jurnal
- Stok, kartu stok, transfer, penyesuaian, dan umur stok
- Dokumen untuk semua modul: draf, ajukan, setujui, tolak, batalkan, cetak, dan riwayat
- Kotak persetujuan dan pencarian untuk semua modul
- Layar kasir dengan barcode dan uang kembali
- Jurnal otomatis, neraca saldo, dan pemeriksaan data
- Tampilan untuk komputer dan HP

## Pasang di Laragon

1. Pastikan PHP 8.3 ke atas, Composer, Node, dan PostgreSQL 15 ke atas sudah terpasang.
2. Aktifkan ekstensi `pdo_pgsql` dan `pgsql` di menu PHP Laragon.
3. Jalankan `pasang.bat`, lalu isi kata sandi pengguna `postgres` saat diminta.
4. Buka <http://erpify.test>.

Semua akun contoh memakai kata sandi `rahasia123`:

| Akun | Peran |
| --- | --- |
| `hendra@tobarasa.test` | Direktur, semua hak akses |
| `rina@tobarasa.test` | Manajer pembelian |
| `sari@tobarasa.test` | Admin pembelian, cabang Medan |
| `yusuf@tobarasa.test` | Staf gudang, cabang Medan |
| `putri@tobarasa.test` | Kasir, cabang Medan |

Umur stok dan pemeriksaan data dihitung oleh layanan Rust. Pasang Rust dari <https://rustup.rs>, lalu:

```
cd engine
cargo run --release
```

## Susunan folder

| Folder | Isi |
| --- | --- |
| `config/modules` | Satu berkas per modul: judul, ikon, menu, data induk, dan jenis dokumen |
| `app/Support` | Membaca berkas modul: kolom, menu, hak akses, ringkasan |
| `app/Documents` | Aturan dokumen: simpan, ajukan, setujui, batalkan |
| `app/Http/Controllers` | Satu folder per bagian aplikasi |
| `resources/views/pages` | Halaman, satu folder per bagian |
| `resources/views/components` | `ui` untuk tombol dan isian, `document` untuk dokumen, `bento` untuk ringkasan |
| `resources/css`, `resources/js` | Satu berkas per urusan |
| `database/schema` | Tabel dan aturan database, satu berkas per topik |
| `engine` | Layanan hitung Rust |

## Menambah dokumen atau modul

Dokumen baru cukup ditulis di `config/modules`. Contoh isi `records`:

```php
'pinjam-alat' => [
    'prefix' => 'PJ', 'title' => 'Peminjaman alat', 'one' => 'peminjaman alat', 'party' => 'peminjam',
    'about' => 'Alat yang dipinjam karyawan.',
    'fields' => ['peminjam' => 'Peminjam|data:karyawan', 'kembali' => 'Kembali pada|date'],
    'lines' => ['Alat', ['alat' => 'Alat|text|Bor;Tangga', 'jumlah' => 'Jumlah|number|1;2']],
],
```

Daftar, formulir, rincian, cetak, persetujuan, pencarian, dan tesnya langsung ikut. Untuk modul baru, tambah satu berkas lalu jalankan `php artisan erpify:pasang` agar hak aksesnya terdaftar. Setelah itu beri hak akses ke peran lewat menu Pengaturan.

## Aturan yang dijaga database

- Stok tidak bisa minus, dan debit selalu sama dengan kredit.
- Dokumen yang sudah disetujui terkunci. Nomornya urut dan tidak kembar.
- Data antar perusahaan terpisah lewat Row Level Security. Aplikasi masuk sebagai `erpify`, bukan `postgres`.

## Batasan saat ini

- Stok dan jurnal otomatis baru berjalan di pembelian dan gudang. Penjualan, kasir, gaji, dan modul lain sudah mencatat dokumen dan persetujuan, tetapi belum mengurangi stok atau membuat jurnal.
- Belum ada API untuk aplikasi HP.

## Uji

```
php artisan test
cd engine && cargo test
database/schema/test.sh
```
