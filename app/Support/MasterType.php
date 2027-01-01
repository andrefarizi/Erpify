<?php

namespace App\Support;

/** Satu jenis data induk. Yang tidak menyebut 'table' disimpan di tabel umum entries. */
final readonly class MasterType
{
    public string $title;

    public string $one;

    public string $about;

    public string $table;

    public string $code;

    public bool $isEntry;

    /** @var array<string, array<string, Field>> judul bagian formulir => isiannya */
    public array $sections;

    /** @var array<string, Field> */
    public array $fields;

    /** @var array<string, Field> isian formulir ditambah keterangan yang hanya tampil */
    public array $known;

    /** @var list<Column> */
    public array $list;

    public function __construct(public string $type, public string $module, public array $config)
    {
        $this->title = $config['title'];
        $this->one = $config['one'];
        $this->about = $config['about'];
        $this->table = $config['table'] ?? 'entries';
        $this->code = $config['code'] ?? 'code';
        $this->isEntry = ! isset($config['table']);
        $this->sections = array_map(Field::parseAll(...), $config['sections']);
        $this->fields = array_merge(...array_values($this->sections));
        $this->known = $this->fields + Field::parseAll($config['extra']);
        $this->list = Column::parseAll($config['list'], $config['widths'], $this->known);
    }

    /** Kolom tetap yang membedakan jenis ini di tabelnya. */
    public function where(): array
    {
        return $this->isEntry ? ['type' => $this->type] : ($this->config['where'] ?? []);
    }

    public function ability(string $action): string
    {
        if (isset($this->config['ability'])) {
            return $this->config['ability'];
        }

        return $this->isEntry && $this->module !== 'data-induk' && $this->module !== 'pengaturan' ? $this->module.($action === 'view' ? '.view' : '.create') : "master_data.$action";
    }
}
