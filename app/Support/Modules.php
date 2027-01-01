<?php

namespace App\Support;

use App\Documents\DocumentType;
use Illuminate\Support\Facades\DB;

/** Pintu masuk ke config/modules. Satu berkas di sana sama dengan satu modul. */
final class Modules
{
    public static function all(): array
    {
        return once(function () {
            $modules = config('modules');
            uasort($modules, fn ($a, $b) => $a['order'] <=> $b['order']);

            return $modules;
        });
    }

    /** @return array<string, DocumentType> */
    public static function documents(?string $module = null): array
    {
        $all = once(function () {
            $types = [];
            foreach (self::all() as $slug => $config) {
                foreach (['documents' => false, 'records' => true] as $key => $isRecord) {
                    foreach ($config[$key] ?? [] as $type => $definition) {
                        $types[$type] = new DocumentType($type, $slug, $config, $definition, $isRecord);
                    }
                }
            }

            return $types;
        });

        return $module === null ? $all : array_filter($all, fn (DocumentType $d) => $d->module === $module);
    }

    /** @return array<string, MasterType> */
    public static function masters(?string $module = null): array
    {
        $all = once(function () {
            $types = [];
            foreach (self::all() as $slug => $config) {
                foreach ($config['masters'] ?? [] as $type => $definition) {
                    $types[$type] = new MasterType($type, $slug, $definition);
                }
            }

            return $types;
        });

        return $module === null ? $all : array_filter($all, fn (MasterType $m) => $m->module === $module);
    }

    /**
     * Dipanggil sebagai pemilik database setelah modul baru ditambahkan.
     * Tiap jenis dokumen punya empat hak. Halaman dan data milik modul memakai hak modul, misalnya keuangan.view.
     */
    public static function syncPermissions(string $connection): void
    {
        $codes = [];
        foreach (array_keys(self::all()) as $module) {
            array_push($codes, "$module.view", "$module.create");
        }
        foreach (self::documents() as $doc) {
            foreach (['view', 'create', 'approve', 'void'] as $action) {
                $codes[] = $doc->ability($action);
            }
        }
        DB::connection($connection)->table('permissions')->insertOrIgnore(array_map(fn ($c) => ['code' => $c], array_unique($codes)));
    }
}
