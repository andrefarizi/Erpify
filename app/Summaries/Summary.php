<?php

namespace App\Summaries;

use App\Documents\DocumentFilter;
use App\Documents\DocumentType;
use App\Support\Modules;
use App\Support\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Ringkasan satu modul. Kelas turunannya cukup menulis kotak apa saja yang tampil dan dari mana angkanya.
 * Urutan di tiles() sama dengan urutan di layar. Bentuk tiap kotak ada di resources/views/components/bento.
 */
abstract class Summary
{
    /** Hari kerja terakhir, supaya ringkasan tidak kosong di awal bulan atau hari libur. */
    protected Carbon $today;

    public string $title;

    public string $about;

    public function __construct()
    {
        $this->today = Period::today();
    }

    /** @return list<array> */
    abstract public function tiles(): array;

    /** @return list<array{0: string, 1: ?string, 2: string}> tulisan, ikon, alamat. Yang terakhir menjadi tombol utama. */
    public function buttons(): array
    {
        return [];
    }

    public static function for(string $module): ?self
    {
        $class = __NAMESPACE__.'\\'.Str::studly($module).'Summary';

        return class_exists($class) ? app($class) : null;
    }

    // Bentuk kotak

    protected function stat(string $title, string|int $value, string $note, ?string $url = null, bool $danger = false, string $size = '1x1'): array
    {
        return ['type' => 'stat', 'size' => $size, 'title' => $title, 'value' => is_int($value) ? angka($value) : $value, 'note' => $note, 'href' => $url, 'danger' => $danger];
    }

    protected function ring(string $title, string $note, float $percent, ?string $url = null): array
    {
        return ['type' => 'ring', 'size' => '1x1', 'title' => $title, 'note' => $note, 'percent' => (int) round($percent), 'href' => $url];
    }

    /**
     * @param  array<string, list<float>>  $series  nama seri => nilai tiap label
     * @param  bool|int  $mark  batang yang diberi angka: yang terakhir, atau urutan ke sekian
     */
    protected function bars(string $title, string $note, array $labels, array $series, string $size = '2x2', bool|int $mark = false): array
    {
        return ['type' => 'bars', 'size' => $size, 'title' => $title, 'note' => $note, 'labels' => $labels, 'series' => $series, 'mark' => $mark];
    }

    /** @param list<array> $rows judul, keterangan, tulisan kanan, alamat */
    protected function hero(string $title, string $value, string $note, array $rows, string $size = '2x2', ?string $url = null): array
    {
        return ['type' => 'hero', 'size' => $size, 'title' => $title, 'value' => $value, 'note' => $note, 'rows' => $rows, 'href' => $url];
    }

    /** @param list<array> $rows judul, keterangan, tulisan kanan (diawali ! bila perlu perhatian, # bila label), alamat */
    protected function rows(string $title, array $rows, string $size = '2x2'): array
    {
        return ['type' => 'rows', 'size' => $size, 'title' => $title, 'rows' => $rows];
    }

    /** @param list<array> $rows label, tulisan (diawali ! bila perlu perhatian), persen, alamat */
    protected function meters(string $title, array $rows, string $size = '2x2'): array
    {
        return ['type' => 'meters', 'size' => $size, 'title' => $title, 'rows' => $rows];
    }

    /** @param array<string, string|int> $items keterangan => angka */
    protected function steps(string $title, array $items, string $size = '2x1', bool $arrows = false): array
    {
        return ['type' => 'steps', 'size' => $size, 'title' => $title, 'items' => $items, 'arrows' => $arrows];
    }

    /** @param array<string, float|int> $rows label => nilai */
    protected function ranks(string $title, array $rows, ?callable $format = null, string $size = '2x2'): array
    {
        return ['type' => 'ranks', 'size' => $size, 'title' => $title, 'rows' => $rows, 'texts' => array_map($format ?? angka(...), $rows)];
    }

    /** Kotak tombol. Tidak tampil bila alamatnya null, misalnya karena pengguna tidak berhak. */
    protected function action(string $label, string $icon, ?string $url, ?string $note = null): array
    {
        return ['type' => 'action', 'size' => '1x1', 'label' => $label, 'icon' => $icon, 'href' => $url, 'note' => $note];
    }

    // Sumber angka

    protected function doc(string $type): DocumentType
    {
        return Modules::documents()[$type];
    }

    protected function docs(string $type): Builder
    {
        $doc = $this->doc($type);

        return DB::table("$doc->table as d")->where('d.branch_id', session('branch_id'))->when($doc->isRecord, fn ($q) => $q->where('d.type', $type));
    }

    /** Jumlah dokumen menurut aturan tab, misalnya submitted atau late:batas. */
    protected function count(string $type, ?string $rule = null): int
    {
        $query = $this->docs($type);

        return ($rule ? DocumentFilter::apply($query, $this->doc($type), $rule) : $query)->count();
    }

    /** Nilai rupiah semua dokumen di satu bulan. Yang draf, ditolak, dan batal tidak dihitung. */
    protected function amount(string $type, int $monthsAgo = 0): float
    {
        return (float) $this->docs($type)->whereBetween('d.doc_date', Period::month($monthsAgo))->whereNotIn('d.status', ['draft', 'rejected', 'void'])->sum(DB::raw($this->doc($type)->sqlTotal()));
    }

    /** @return array{0: list<string>, 1: list<float>} nama bulan dan nilainya, bulan ini paling akhir */
    protected function monthly(string $type, string $sum = 'count(*)', int $months = 6, ?callable $where = null, float $divide = 1, bool $rejected = false): array
    {
        $first = $this->today->copy()->startOfMonth()->subMonths($months - 1);
        $found = $this->docs($type)->where('d.doc_date', '>=', $first->toDateString())->whereNotIn('d.status', ['draft', 'void', ...$rejected ? [] : ['rejected']])->when($where, fn ($q) => $where($q) ?? $q)
            ->groupByRaw("to_char(d.doc_date, 'YYYY-MM')")->selectRaw("to_char(d.doc_date, 'YYYY-MM') as m, $sum as n")->pluck('n', 'm');
        $labels = $values = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $first->copy()->addMonths($i);
            $labels[] = $month->translatedFormat('M');
            $values[] = round(($found[$month->format('Y-m')] ?? 0) / $divide, 1);
        }

        return [$labels, $values];
    }

    /** Dokumen terbaru lengkap dengan isian data, nama pihak, dan statusnya. */
    protected function latest(string $type, int $limit, ?callable $where = null, string $order = 'd.doc_date desc, d.id desc'): Collection
    {
        $doc = $this->doc($type);

        return $this->docs($type)->when($where, fn ($q) => $where($q) ?? $q)->orderByRaw($order)->limit($limit)
            ->selectRaw("d.*, {$doc->sqlParty()} as party_name, {$doc->sqlTotal()} as total, {$doc->sqlStatus()} as state".$doc->sqlComputed())->get()
            ->each(function ($row) use ($type) {
                $row->data = json_decode($row->data, true);
                $row->url = route('documents.show', [$type, $row->id]);
                $row->short = self::short($row->number);
            });
    }

    /** Data induk aktif di entries, lengkap dengan isiannya. */
    protected function entries(string $type): Collection
    {
        return DB::table('entries')->where(['type' => $type, 'is_active' => true])->orderBy('id')->get()->each(fn ($e) => $e->data = json_decode($e->data, true));
    }

    /** Nilai isian data sebagai angka SQL, misalnya untuk sum(). */
    protected static function num(string $key): string
    {
        return "(d.data->>'$key')::numeric";
    }

    /** Stok di gudang cabang ini. */
    protected function stock(): Builder
    {
        return DB::table('stock_balances as s')->join('warehouses as w', 'w.id', 's.warehouse_id')->join('products as p', 'p.id', 's.product_id')->where('w.branch_id', session('branch_id'));
    }

    /**
     * Produk yang stoknya di gudang pertama cabang ini sudah dekat minimum. Pesanan pelanggan diambil dari gudang itu.
     *
     * @return Collection<int, object{id: int, name: string, min_stock: float, qty: float}> paling kritis di atas
     */
    protected function low(int $limit): Collection
    {
        return $this->stock()->where('p.min_stock', '>', 0)->where('w.id', DB::table('warehouses')->where('branch_id', session('branch_id'))->min('id'))->groupBy('p.id', 'p.name', 'p.min_stock')
            ->havingRaw('sum(s.qty) <= p.min_stock * 1.2')->orderByRaw('sum(s.qty) / p.min_stock')->limit($limit)->selectRaw('p.id, p.name, p.min_stock, sum(s.qty) as qty')->get();
    }

    /** Penjualan bersih tiap bulan dari buku besar, bulan ini paling akhir. */
    protected function sales(int $months): array
    {
        $first = $this->today->copy()->startOfMonth()->subMonths($months - 1);
        $found = DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')
            ->where('j.branch_id', session('branch_id'))->where('a.code', '4100')->where('j.entry_date', '>=', $first->toDateString())->whereRaw("j.source_type is distinct from 'closing'")
            ->groupByRaw('1')->selectRaw("to_char(j.entry_date, 'YYYY-MM') as m, sum(l.credit - l.debit) as n")->pluck('n', 'm');
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $first->copy()->addMonths($i);
            $out[$month->translatedFormat('M')] = (float) ($found[$month->format('Y-m')] ?? 0);
        }

        return $out;
    }

    protected function create(string $type): ?string
    {
        return Gate::allows($this->doc($type)->ability('create')) ? route('documents.create', $type) : null;
    }

    protected function list(string $type, ?string $tab = null): string
    {
        return route('documents.index', array_filter([$type, 'tab' => $tab]));
    }

    /** PO/MDN/2026/12/00045 menjadi PO 00045. */
    protected static function short(?string $number): string
    {
        return $number ? strtok($number, '/').' '.substr(strrchr($number, '/'), 1) : 'Draf';
    }

    /** Naik 8% dari November */
    protected function change(float $now, float $before): string
    {
        if ($before <= 0) {
            return 'Belum ada pembanding';
        }
        $percent = round(($now - $before) / $before * 100);

        return ($percent === 0.0 ? 'Sama dengan ' : ($percent > 0 ? 'Naik ' : 'Turun ').abs($percent).'% dari ').$this->today->copy()->startOfMonth()->subMonth()->translatedFormat('F');
    }

    /** Sisa waktu sampai tanggal: 4 Jan, atau !Telat 2 hari. */
    protected function due(?string $date): string
    {
        if (! $date) {
            return '-';
        }
        $days = (int) Carbon::parse(substr($date, 0, 10))->diffInDays($this->today);

        return $days > 0 ? "!Telat $days hari" : tanggal($date, 'j M');
    }
}
