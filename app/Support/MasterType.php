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

    /** @var array<string, Field> */
    public array $fields;

    public function __construct(public string $type, public string $module, public array $config)
    {
        $this->title = $config['title'];
        $this->one = $config['one'];
        $this->about = $config['about'];
        $this->table = $config['table'] ?? 'entries';
        $this->code = $config['code'] ?? 'code';
        $this->isEntry = ! isset($config['table']);
        $this->fields = Field::parseAll($this->isEntry
            ? ['code' => ($config['code_label'] ?? 'Kode').'|text', 'name' => $config['name']] + $config['fields'] + ['is_active' => 'Aktif|checkbox']
            : $config['fields']);
    }

    /** Kolom tetap yang membedakan jenis ini di tabelnya. */
    public function where(): array
    {
        return $this->isEntry ? ['type' => $this->type] : ($this->config['where'] ?? []);
    }

    public function ability(string $action): string
    {
        return $this->isEntry ? $this->module.($action === 'view' ? '.view' : '.create') : "master_data.$action";
    }
}
