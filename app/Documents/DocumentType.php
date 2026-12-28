<?php

namespace App\Documents;

use App\Support\Field;

/**
 * Satu jenis dokumen dari config/modules.
 * 'documents' punya tabel sendiri dan mengubah stok atau jurnal. 'records' disimpan di tabel umum records.
 */
final readonly class DocumentType
{
    /** Status sesudah draf ditentukan alurnya: approval lewat persetujuan, posting dan direct langsung selesai. */
    private const LABELS = ['draft' => 'Draf', 'submitted' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'posted' => 'Selesai', 'void' => 'Batal'];

    public string $title;

    public string $menu;

    public string $one;

    public string $about;

    public string $color;

    public string $flow;

    public string $table;

    public string $lines;

    public string $partyLabel;

    public ?string $totalLabel;

    public string $void;

    /** [jenis dokumen berikutnya, tulisan tombol, penjelasan] */
    public ?array $next;

    /** @var array<string, string> */
    public array $labels;

    /** @var array<string, Field> */
    public array $fields;

    /** @var array<string, Field> Kolom baris. Hanya untuk records. */
    public array $columns;

    public function __construct(public string $type, public string $module, array $moduleConfig, public array $config, public bool $isRecord)
    {
        $this->title = $config['title'];
        $this->menu = $config['menu'] ?? $config['title'];
        $this->one = $config['one'];
        $this->about = $config['about'];
        $this->color = $moduleConfig['color'];
        $this->flow = $config['flow'] ?? 'approval';
        $this->table = $isRecord ? 'records' : $config['table'];
        $this->lines = $isRecord ? 'record_lines' : $config['lines'];
        $this->next = $config['next'] ?? null;
        $this->void = $config['void'] ?? 'Nomornya tidak dipakai lagi.';
        $this->labels = ($config['labels'] ?? []) + ($isRecord ? [] : ['posted' => 'Diposting']) + self::LABELS;
        $this->fields = Field::parseAll($config['fields']);
        $this->columns = $isRecord ? Field::parseAll($config['lines'][1]) : [];
        $this->partyLabel = $isRecord ? $this->fields[$config['party']]->label : $config['party_label'];
        $this->totalLabel = $config['total_label'] ?? (isset($config['total']) ? 'Total' : null);
    }

    public function handler(): Handler
    {
        return app($this->isRecord ? RecordHandler::class : StockHandler::class);
    }

    /** Hak akses dokumen stok per jenis, hak akses dokumen umum per modul. */
    public function ability(string $action): string
    {
        return ($this->isRecord ? $this->module : $this->table).".$action";
    }

    /** Hak untuk mengirim draf: posting stok butuh hak setujui, sisanya cukup hak buat. */
    public function submitAbility(): string
    {
        return $this->ability($this->flow === 'posting' ? 'approve' : 'create');
    }

    public function submittedStatus(): string
    {
        return $this->flow === 'approval' ? 'submitted' : 'posted';
    }

    public function submitLabel(): string
    {
        return ['approval' => 'Ajukan', 'posting' => "Posting $this->one", 'direct' => "Simpan $this->one"][$this->flow];
    }

    public function sqlParty(): string
    {
        return $this->isRecord ? 'd.party' : $this->config['party'];
    }

    public function sqlTotal(): string
    {
        return $this->isRecord ? 'd.amount' : ($this->config['total'] ?? 'null::numeric');
    }

    /** Menghitung satu baris dari rumus seperti "jumlah*harga" atau "gaji+tunjangan-potongan". */
    public function lineAmount(array $line): float
    {
        preg_match_all('/([+-]?)([a-z_*]+)/', $this->config['total'], $terms, PREG_SET_ORDER);

        return round(array_sum(array_map(
            fn ($t) => ($t[1] === '-' ? -1 : 1) * array_product(array_map(fn ($key) => (float) ($line[$key] ?? 0), explode('*', $t[2]))),
            $terms,
        )), 2);
    }
}
