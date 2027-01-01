<?php

namespace Database\Seeders;

/** Nama usaha dan barang buatan untuk data contoh. Urutannya tetap supaya hasilnya selalu sama. */
final class Names
{
    private const WORDS = ['Maju Bersama', 'Sumber Rezeki', 'Cahaya Baru', 'Mitra Jaya', 'Sentosa', 'Harapan Kita', 'Mandiri', 'Sahabat', 'Bintang Timur', 'Permata', 'Setia Kawan', 'Anugerah', 'Gembira', 'Horas', 'Martabe', 'Tao Toba', 'Simpang Empat', 'Lestari', 'Makmur', 'Pelangi', 'Karya Muda', 'Dua Putri', 'Tiga Saudara', 'Sederhana', 'Barokah'];

    private const SHOPS = ['Toko', 'Warung', 'Kedai', 'Grosir', 'RM', 'Minimarket', 'Swalayan'];

    private const AREAS = ['Medan', 'Medan', 'Deli Serdang', 'Binjai', 'Medan', 'Tebing Tinggi', 'Belawan'];

    /** kategori => [jumlah barang, satuan, harga pokok per ukuran terkecil, jenis, ukuran => kelipatan harga] */
    public const PRODUCTS = [
        'Kopi dan teh' => [79, 'Pcs', 9000, ['Kopi Lintong', 'Kopi Mandailing', 'Kopi Gayo', 'Kopi Karo', 'Kopi tubruk', 'Kopi susu bubuk', 'Teh melati', 'Teh hijau', 'Teh celup', 'Teh hitam', 'Kopi Tarutung', 'Kopi Simalungun', 'Teh jahe', 'Kopi luwak'], ['100 g' => 1, '200 g' => 1.9, '250 g' => 2.3, '500 g' => 4.4, '1 kg' => 8.5, '2 kg' => 16.5]],
        'Beras' => [21, 'Sak', 13500, ['Beras Ramos', 'Beras Pandan Wangi', 'Beras Siudang', 'Beras Kuku Balam', 'Beras merah', 'Beras ketan'], ['5 kg' => 5, '10 kg' => 9.8, '25 kg' => 24, '50 kg' => 47.5]],
        'Minyak' => [30, 'Botol', 17500, ['Minyak sawit', 'Minyak kelapa', 'Minyak jagung', 'Minyak curah', 'Minyak wijen', 'Margarin', 'Minyak bekatul', 'Minyak kanola'], ['250 ml' => 0.4, '500 ml' => 0.7, '1 L' => 1, '2 L' => 1.95]],
        'Pemanis' => [17, 'Pcs', 16000, ['Gula pasir', 'Gula batu', 'Gula merah', 'Gula semut', 'Madu hutan', 'Sirup markisa'], ['250 g' => 0.4, '500 g' => 0.7, '1 kg' => 1]],
        'Bumbu' => [62, 'Pcs', 4500, ['Kunyit bubuk', 'Ketumbar', 'Lada putih', 'Lada hitam', 'Cabai bubuk', 'Kemiri', 'Jahe bubuk', 'Bawang goreng', 'Kaldu ayam', 'Kecap manis', 'Saus cabai', 'Terasi', 'Merica', 'Bumbu rendang', 'Bumbu arsik', 'Asam jawa'], ['50 g' => 1, '100 g' => 1.8, '250 g' => 4, '500 g' => 7.6]],
        'Kemasan' => [9, 'Pcs', 450, ['Kantong kertas', 'Dus karton', 'Plastik klip'], ['kecil' => 1, 'sedang' => 1.7, 'besar' => 2.6]],
        'Minuman' => [72, 'Botol', 3200, ['Air mineral', 'Teh botol', 'Kopi kaleng', 'Jus markisa', 'Jus terong belanda', 'Susu cokelat', 'Susu stroberi', 'Minuman isotonik', 'Air soda', 'Cincau', 'Sari kacang hijau', 'Kelapa muda', 'Jus jeruk', 'Susu kedelai', 'Minuman jahe', 'Es lilin'], ['200 ml' => 1, '330 ml' => 1.4, '600 ml' => 1.9, '1 L' => 3, '1,5 L' => 4]],
        'Makanan ringan' => [63, 'Pcs', 5200, ['Keripik singkong', 'Keripik pisang', 'Kacang garing', 'Kacang bawang', 'Biskuit kelapa', 'Wafer cokelat', 'Kerupuk udang', 'Kerupuk bawang', 'Opak', 'Kue bawang', 'Permen jahe', 'Cokelat batang', 'Roti kering', 'Dodol', 'Kembang goyang', 'Stik keju'], ['60 g' => 1, '120 g' => 1.8, '250 g' => 3.5, '500 g' => 6.6]],
        'Bahan kue' => [45, 'Pcs', 8800, ['Tepung terigu', 'Tepung beras', 'Tepung ketan', 'Tepung tapioka', 'Tepung maizena', 'Ragi', 'Baking powder', 'Vanili', 'Cokelat masak', 'Kelapa parut', 'Santan bubuk', 'Agar agar'], ['250 g' => 0.6, '500 g' => 1, '1 kg' => 1.9, '5 kg' => 9]],
    ];

    /** Margin jual bawaan tiap kategori, dalam persen. */
    public const MARGIN = ['Kopi dan teh' => 24, 'Beras' => 8, 'Minyak' => 9, 'Pemanis' => 19, 'Bumbu' => 17, 'Kemasan' => 12, 'Minuman' => 22, 'Makanan ringan' => 25, 'Bahan kue' => 15];

    /** @return list<array{0: string, 1: string}> nama dan keterangan */
    public static function customers(int $count): array
    {
        return array_map(function ($i) {
            $shop = self::SHOPS[$i % count(self::SHOPS)];

            return [$shop.' '.self::WORDS[intdiv($i * 3, 2) % count(self::WORDS)].($i >= 25 ? ' '.(intdiv($i, 25) + 1) : ''), $shop.', '.self::AREAS[$i % count(self::AREAS)]];
        }, range(0, $count - 1));
    }

    /** @return list<array{0: string, 1: string}> */
    public static function vendors(int $count): array
    {
        $kinds = ['Bumbu', 'Kemasan', 'Minuman', 'Makanan ringan', 'Tepung', 'Gula', 'Beras', 'Minyak'];

        return array_map(fn ($i) => [['CV', 'PT', 'UD'][$i % 3].' '.$kinds[$i % 8].' '.self::WORDS[($i * 2 + 1) % count(self::WORDS)], $kinds[$i % 8].', '.self::AREAS[$i % count(self::AREAS)]], range(0, $count - 1));
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string, 4: int}> kode, nama, kategori, satuan, harga pokok */
    public static function products(): array
    {
        $out = [];
        foreach (self::PRODUCTS as $category => [$count, $unit, $base, $kinds, $sizes]) {
            $made = 0;
            foreach ($kinds as $i => $kind) {
                foreach ($sizes as $size => $times) {
                    if ($made++ < $count) {
                        $out[] = [strtoupper(substr(preg_replace('/[aiueo ]/i', '', $kind.$category), 0, 3)).'-'.sprintf('%03d', $made + 100), "$kind $size", $category, $unit, (int) round($base * $times * (1 + $i * 0.03), -2)];
                    }
                }
            }
        }

        return $out;
    }
}
