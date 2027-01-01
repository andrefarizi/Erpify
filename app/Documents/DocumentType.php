<?php

namespace App\Documents;

use App\Support\Column;
use App\Support\Field;
use App\Support\Period;
use Illuminate\Support\Carbon;

/**
 * Satu jenis dokumen dari config/modules.
 * 'documents' punya tabel sendiri dan mengubah stok atau jurnal. 'records' disimpan di tabel umum records.
 */
final readonly class DocumentType
{
    /** Status sesudah draf, sesuai alurnya: lewat persetujuan, langsung berjalan, atau langsung selesai. */
    private const FLOWS = ['approval' => ['submitted'], 'send' => ['submitted', 'approved'], 'posting' => ['posted'], 'direct' => ['posted']];

    /** Jenis yang punya halaman sendiri ('page') tidak memakai daftar dan formulir umum, jadi bentuknya boleh kosong. */
    private const PAGE = ['tabs' => [], 'fields' => [], 'extra' => [], 'list' => [], 'widths' => [], 'detail' => [], 'chain' => [], 'search' => 'Cari nomor', 'create' => 'Buat',
        'lines' => ['title' => 'Rincian', 'fields' => [], 'extra' => [], 'form' => [], 'form_widths' => [], 'detail' => [], 'detail_widths' => []], 'next' => ['status' => '', 'text' => null, 'buttons' => []]];

    private const LABELS = ['draft' => 'Draf', 'submitted' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'posted' => 'Selesai', 'void' => 'Batal'];

    public string $title;

    public string $menu;

    public string $one;

    public string $about;

    public string $color;

    public string $flow;

    public string $table;

    public string $lines;

    /** @var array<string, string> status => tulisan di label */
    public array $labels;

    /** @var array<string, string> tulisan tab => aturan, lihat DocumentFilter */
    public array $tabs;

    /** @var array<string, Field> isian di formulir */
    public array $fields;

    /** @var array<string, Field> isian formulir ditambah keterangan yang hanya tampil di daftar dan rincian */
    public array $known;

    /** @var list<Column> kolom daftar */
    public array $list;

    /** @var array<string, string> judul => isian di halaman rincian */
    public array $detail;

    /** @var array<string, Field> isian baris */
    public array $columns;

    /** @var list<Column> */
    public array $lineForm;

    /** @var list<Column> */
    public array $lineDetail;

    /** @var array<string, string> langkah perjalanan dokumen => jenis dokumennya, kosong bila bukan dokumen */
    public array $chain;

    /** @var array{status: string, text: ?string, buttons: array<string, string>} */
    public array $next;

    public array $config;

    public function __construct(public string $type, public string $module, array $moduleConfig, array $config, public bool $isRecord)
    {
        $this->config = $config += isset($config['page']) ? self::PAGE : [];
        $this->title = $config['title'];
        $this->menu = $config['menu'] ?? $config['title'];
        $this->one = $config['one'];
        $this->about = $config['about'];
        $this->color = $config['color'] ?? $moduleConfig['color'];
        $this->flow = $config['flow'] ?? 'approval';
        $this->table = $config['table'] ?? 'records';
        $this->lines = $config['line_table'] ?? 'record_lines';
        $this->labels = ($config['labels'] ?? []) + self::LABELS;
        $this->tabs = $config['tabs'];
        $this->fields = Field::parseAll($config['fields']);
        $this->known = $this->fields + Field::parseAll($config['extra']);
        $this->list = Column::parseAll($config['list'], $config['widths'], $this->known);
        $this->detail = $config['detail'];
        $line = $config['lines'];
        $this->columns = Field::parseAll($line['fields']);
        $all = $this->columns + Field::parseAll($line['extra']);
        $this->lineForm = Column::parseAll($line['form'], $line['form_widths'], $all);
        $this->lineDetail = Column::parseAll($line['detail'], $line['detail_widths'], $all);
        $this->chain = $config['chain'];
        $this->next = $config['next'];
    }

    public function handler(): Handler
    {
        return app($this->isRecord ? RecordHandler::class : StockHandler::class);
    }

    /** Hak akses per jenis dokumen, misalnya purchase_orders.approve atau faktur.create. */
    public function ability(string $action): string
    {
        return ($this->isRecord ? $this->type : $this->table).".$action";
    }

    /** Hak untuk mengirim draf: posting stok butuh hak setujui, sisanya cukup hak buat. */
    public function submitAbility(): string
    {
        return $this->ability($this->flow === 'posting' ? 'approve' : 'create');
    }

    /** @return list<string> status yang dilewati saat draf dikirim */
    public function submitSteps(): array
    {
        return self::FLOWS[$this->flow];
    }

    public function sqlParty(): string
    {
        return $this->isRecord ? 'd.party' : $this->config['party'];
    }

    public function sqlTotal(): string
    {
        return $this->isRecord ? 'd.amount' : ($this->config['amount'] ?? 'null::numeric');
    }

    /** Status di layar. Pesanan yang semua barangnya datang tampil selesai walau di tabel masih disetujui. */
    public function sqlStatus(): string
    {
        return $this->config['status'] ?? 'd.status::text';
    }

    /** Label untuk dokumen berjalan yang tanggalnya sudah lewat, misalnya Lewat 12 hari. */
    public function overdue(string $state, array $values): ?string
    {
        [$key, $text] = $this->config['overdue'] ?? [null, null];
        $days = $key && $state === 'approved' && isset($values[$key]) ? (int) Carbon::parse(substr($values[$key], 0, 10))->diffInDays(Period::today()) : 0;

        return $days > 0 ? strtr($text, ['{n}' => $days]) : null;
    }

    /** Isian yang dihitung database, misalnya jumlah barang. */
    public function sqlComputed(): string
    {
        return implode('', array_map(fn ($sql, $key) => ", $sql as \"$key\"", $this->config['computed'] ?? [], array_keys($this->config['computed'] ?? [])));
    }

    public function hasAmount(): bool
    {
        return isset($this->config['totals']) || isset($this->config['total']);
    }

    /** Isian baris yang dihitung, misalnya ['total' => 'jumlah*harga']. */
    public function formulas(): array
    {
        return $this->config['lines']['hitung'] ?? [];
    }

    /** Mengisi kolom hitungan di satu baris. */
    public function calculate(array $line): array
    {
        foreach ($this->formulas() as $key => $formula) {
            preg_match_all('/([+-]?)([a-z_*]+)/', $formula, $terms, PREG_SET_ORDER);
            $line[$key] = round(array_sum(array_map(
                fn ($t) => ($t[1] === '-' ? -1 : 1) * array_product(array_map(fn ($name) => (float) ($line[$name] ?? 0) / (($this->columns[$name]->arg ?? '') === '%' ? 100 : 1), explode('*', $t[2]))),
                $terms,
            )), 2);
        }

        return $line;
    }

    /**
     * Baris jumlah di bawah tabel, judul => nilai. Yang terakhir adalah nilai dokumennya.
     *
     * Aturan di config 'totals': sum menjumlahkan kolom utama, sum:kolom menjumlahkan kolom lain, 11% menghitung pajak,
     * -diskon mengurangi dengan isian (persen atau rupiah), +biaya menambah dengan isian, total menulis hasil akhirnya.
     *
     * @return array<string, float>
     */
    public function totals(array $data, array $lines): array
    {
        $main = $this->config['total'] ?? null;
        $sum = fn (?string $key) => round(array_sum(array_map(fn ($l) => (float) ($l[$key] ?? 0), $lines)), 2);
        $total = $main ? $sum($main) : 0.0;
        $out = [];
        foreach ($this->config['totals'] ?? [] as $label => $rule) {
            $key = substr($rule, 1);
            $value = (float) ($data[$key] ?? 0);
            $amount = match (true) {
                $rule === 'sum', $rule === 'total' => $total,
                $rule === 'selisih' => $sum($main) - array_values($out)[1],
                str_starts_with($rule, 'sum:') => $sum(substr($rule, 4)),
                str_ends_with($rule, '%') => round($total * (float) $rule / 100, 2),
                $rule[0] === '-' => -(($this->known[$key]->arg ?? '') === '%' ? round($total * $value / 100, 2) : $value),
                default => $value,
            };
            if (in_array($rule[0], ['-', '+'], true) && ! $amount) {
                continue; // tanpa diskon atau biaya, barisnya tidak perlu ditulis
            }
            if (str_ends_with($rule, '%') || $rule[0] === '-' || $rule[0] === '+') {
                $total += $main ? $amount : 0;
            }
            $out[strtr($label, ['{diskon}' => angka($data['diskon'] ?? 0)])] = $amount;
        }

        return $out;
    }

    /** Nilai dokumen: hasil akhir totals, atau jumlah kolom utama bila totals tidak ditulis. */
    public function amount(array $data, array $lines): ?float
    {
        if (! isset($this->config['total'])) {
            return null;
        }
        $totals = $this->totals($data, $lines);

        return isset($this->config['totals']) && ! array_key_exists('Selisih', $totals)
            ? end($totals)
            : round(array_sum(array_map(fn ($l) => (float) ($l[$this->config['total']] ?? 0), $lines)), 2);
    }
}
