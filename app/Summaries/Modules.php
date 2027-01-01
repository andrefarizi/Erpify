<?php

namespace App\Summaries;

use App\Finance\OpenBills;
use App\Support\Modules as Config;
use App\Support\Period;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Kotak di halaman Semua modul. Modul yang paling sering dipakai lebih besar dan ada di atas. */
final class Modules
{
    /** Modul dengan kotak lebar dan isinya. */
    private const WIDE = ['pembelian' => 'Permintaan, pesanan, penerimaan, dan retur ke pemasok', 'gudang' => 'Stok, transfer, hitung stok, dan kedaluwarsa', 'armada' => 'Rencana muat, BBM, servis, dan insiden kendaraan', 'kontrak' => 'Kontrak, perizinan, surat, dan notulen rapat'];

    private const ORDER = ['pembelian', 'gudang', 'penjualan', 'keuangan', 'sdm', 'kasir', 'produksi', 'kualitas', 'armada', 'proyek', 'pemeliharaan', 'layanan', 'pemasaran', 'kontrak', 'rekrutmen', 'pengaturan'];

    /** Jumlah yang ditulis di bawah nama modul: jenis, status, keterangan. */
    private const COUNTS = [
        'penjualan' => ['pesanan-penjualan', 'approved', 'belum dikirim'], 'sdm' => ['cuti', 'submitted', 'cuti menunggu'], 'kasir' => ['buka-kasir', 'approved', 'kasir buka'], 'produksi' => ['perintah-produksi', 'approved', 'perintah berjalan'],
        'kualitas' => ['ketidaksesuaian', 'approved', 'temuan terbuka'], 'armada' => ['rencana-muat', 'approved', 'kendaraan di jalan'], 'pemeliharaan' => ['perintah-kerja', 'approved', 'perintah kerja'], 'layanan' => ['tiket', 'approved', 'tiket terbuka'],
        'pemasaran' => ['kampanye', 'approved', 'kampanye aktif'], 'rekrutmen' => ['lamaran', 'submitted', 'lamaran baru'],
    ];

    /** @return list<array> */
    public function tiles(array $menu, Collection $waiting): array
    {
        $counts = DB::table('records')->where('branch_id', session('branch_id'))->whereIn('type', array_column(self::COUNTS, 0))->groupBy('type', 'status')->selectRaw('type, status, count(*) as n')->get()->mapWithKeys(fn ($r) => ["$r->type:$r->status" => $r->n]);
        $mine = $waiting->countBy(fn ($d) => Config::documents()[$d->type]->module);
        $tiles = [];
        foreach (self::ORDER as $slug) {
            if (! isset($menu[$slug])) {
                continue;
            }
            $note = match (true) {
                in_array($slug, ['pembelian', 'gudang'], true) => ($mine[$slug] ?? 0) ? "$mine[$slug] menunggu Anda" : 'Tidak ada yang menunggu',
                isset(self::COUNTS[$slug]) => ($counts[self::COUNTS[$slug][0].':'.self::COUNTS[$slug][1]] ?? 0).' '.self::COUNTS[$slug][2],
                $slug === 'keuangan' => (new OpenBills('faktur'))->late()->count().' faktur lewat tempo',
                $slug === 'proyek' => DB::table('entries')->where('type', 'proyek')->whereRaw("data->>'stage' = 'Berjalan'")->count().' proyek berjalan',
                $slug === 'kontrak' => DB::table('records')->where(['type' => 'kontrak', 'status' => 'approved', 'branch_id' => session('branch_id')])->whereRaw("data->>'berakhir' between ? and ?", [Period::today()->toDateString(), Period::today()->addDays(60)->toDateString()])->count().' kontrak hampir habis',
                default => 'Pengguna dan akses',
            };
            $tiles[] = ['label' => $menu[$slug]->title, 'icon' => $menu[$slug]->icon, 'href' => route('modules.show', $slug)] + (isset(self::WIDE[$slug]) ? ['type' => 'feature', 'size' => '2x1', 'note' => self::WIDE[$slug], 'link' => $note] : ['type' => 'action', 'size' => '1x1', 'note' => $note]);
        }

        return $tiles;
    }
}
