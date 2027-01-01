<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Engine;
use App\Support\Table;

/** Dihitung oleh layanan Rust di folder engine: barang yang masuk lebih dulu dianggap keluar lebih dulu. */
final class StockAging extends Report
{
    public const CONTROLS = [];

    /** Barang yang paling lama tersimpan ada di atas, jadi sisanya baru dibuka bila perlu. */
    private const SHORT = 50;

    public function subtitle(): string
    {
        return 'Berapa lama barang sudah tersimpan di cabang '.session('branch');
    }

    public function blocks(): array
    {
        $report = Engine::get('stock-aging');
        if ($report === null) {
            return [['engine' => true]];
        }
        $table = new Table(['Barang' => 0, '0 sampai 30 hari>' => 140, '31 sampai 60 hari>' => 140, '61 sampai 90 hari>' => 140, 'Di atas 90 hari>' => 140, 'Total>' => 120, 'Paling lama>' => 130]);
        $all = $report['rows'];
        $rows = $this->request->boolean('penuh') ? $all : array_slice($all, 0, self::SHORT);
        foreach ($rows as $r) {
            $table->row([Cell::link($r['name'], url("kartu-stok/$r[product_id]"), $r['sku']), ...array_map(fn ($b, $i) => $i === 3 && $b > 0 ? Cell::red(angka($b)) : ($b > 0 ? angka($b) : '-'), $r['buckets'], array_keys($r['buckets'])), Cell::bold(angka($r['qty'])), "$r[oldest_days] hari"]);
        }

        return [$table, ...count($rows) < count($all) ? [['link' => 'Lihat semua '.angka(count($all)).' barang', 'href' => $this->request->fullUrlWithQuery(['penuh' => 1])]] : []];
    }
}
