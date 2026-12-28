# Sistem ERP

ERP untuk perusahaan grosir: pembelian, gudang, dan pembukuan. Dibuat dengan Laravel 13, PostgreSQL, dan Rust.

## Yang sudah jalan

- Masuk, pilih cabang, peran, dan hak akses per dokumen
- Permintaan, pesanan pembelian, dan penerimaan barang, lengkap dengan persetujuan dan pembatalan
- Stok, kartu stok, transfer, penyesuaian, dan umur stok
- Jurnal otomatis, neraca saldo, dan pemeriksaan data
- Data induk dan riwayat perubahan

## Pasang di Laragon

1. Pastikan PHP 8.3 ke atas, Composer, Node, dan PostgreSQL 15 ke atas sudah terpasang.
2. Aktifkan ekstensi `pdo_pgsql` dan `pgsql` di menu PHP Laragon.
3. Jalankan `pasang.bat`, lalu isi kata sandi pengguna `postgres` saat diminta.
4. Buka <http://sistem_erp.test>. Akun contoh: `hendra@tobarasa.test`, `rina@`, `sari@`, dan `yusuf@`, kata sandi `rahasia123`.

Umur stok dan Pemeriksaan data dihitung oleh layanan Rust. Pasang Rust dari <https://rustup.rs>, lalu:

```
cd engine
cargo run --release
```

## Cara kerjanya

- `config/documents.php` berisi semua jenis dokumen. Satu controller melayani semuanya, jadi menambah jenis dokumen cukup menambah tabel dan satu entri.
- `database/schema/erp.sql` menjaga aturan yang tidak boleh dilanggar: stok tidak minus, debit sama dengan kredit, dokumen yang disetujui terkunci, dan data antar perusahaan terpisah.
- Aplikasi masuk ke database sebagai `erp_user`, bukan `postgres`. Migrasi dan seeder memakai koneksi `pgsql_owner`.

## Uji

```
php artisan test
cd engine && cargo test
database/schema/test.sh
```
