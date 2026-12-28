<?php

use App\Support\Modules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['05_aturan_dokumen', '09_dokumen_umum'] as $file) {
            DB::unprepared(file_get_contents(database_path("schema/$file.sql")));
        }
        Modules::syncPermissions(DB::getDefaultConnection());
    }
};
