<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $app = config('database.connections.pgsql');
        $owner = DB::getConfig('username');
        if ($app['username'] === $owner) {
            throw new RuntimeException('DB_USERNAME harus berbeda dari DB_OWNER_USERNAME, supaya data antar perusahaan tetap terpisah.');
        }

        // migrate:fresh hanya menghapus tabel, jadi fungsi dan tipe lama dibersihkan di sini.
        DB::unprepared(<<<'SQL'
            do $$ declare f regprocedure; begin
              for f in select oid::regprocedure from pg_proc where pronamespace = 'public'::regnamespace loop
                execute 'drop function if exists ' || f || ' cascade';
              end loop;
              drop type if exists doc_status, account_type cascade;
            end $$;
            SQL);
        foreach (glob(database_path('schema/0[1-8]_*.sql')) as $file) {
            DB::unprepared(file_get_contents($file));
        }

        $user = '"'.str_replace('"', '""', $app['username']).'"';
        $verb = DB::scalar('select 1 from pg_roles where rolname = ?', [$app['username']]) ? 'alter' : 'create';
        DB::unprepared("$verb role $user login password ".DB::getPdo()->quote($app['password']));
        DB::unprepared("grant erpify_app to $user");
    }
};
