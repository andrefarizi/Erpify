<?php

use App\Support\Modules;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

Artisan::command('erpify:pasang {--contoh : Isi data contoh}', function () {
    if (! extension_loaded('pdo_pgsql')) {
        $this->error('Ekstensi PHP pdo_pgsql belum aktif. Di Laragon: menu PHP, Extensions, centang pdo_pgsql dan pgsql, lalu ulangi.');

        return 1;
    }
    $owner = config('database.connections.pgsql_owner');
    $password = $owner['password'] ?: (string) $this->secret("Kata sandi PostgreSQL untuk pengguna {$owner['username']}");
    $values = ['DB_OWNER_PASSWORD' => $password];
    if (config('database.connections.pgsql.password') === 'ganti-kata-sandi-ini') {
        $values['DB_PASSWORD'] = Str::random(32);
    }
    if (! config('services.engine.token')) {
        $values['ENGINE_TOKEN'] = Str::random(40);
    }

    config(['database.connections.pgsql_owner' => ['database' => 'postgres', 'password' => $password] + $owner]);
    try {
        if (! DB::connection('pgsql_owner')->scalar('select 1 from pg_database where datname = ?', [$owner['database']])) {
            DB::connection('pgsql_owner')->statement('create database "'.str_replace('"', '""', $owner['database']).'"');
        }
    } catch (PDOException $e) {
        $this->error('Tidak bisa masuk ke PostgreSQL: '.$e->getMessage());

        return 1;
    }

    $env = file_get_contents(base_path('.env'));
    foreach ($values as $key => $value) {
        $line = $key.'="'.addcslashes($value, '\\"$').'"';
        $env = preg_replace_callback("/^$key=.*$/m", fn () => $line, $env);
    }
    file_put_contents(base_path('.env'), $env);

    DB::purge('pgsql_owner');
    config(['database.connections.pgsql_owner' => ['password' => $password] + $owner, 'database.connections.pgsql.password' => $values['DB_PASSWORD'] ?? config('database.connections.pgsql.password')]);
    $this->call('migrate', ['--database' => 'pgsql_owner', '--force' => true]);
    Modules::syncPermissions('pgsql_owner');
    if ($this->option('contoh') && ! DB::connection('pgsql_owner')->table('companies')->exists()) {
        $this->call('db:seed', ['--database' => 'pgsql_owner', '--force' => true]);
    }
    $this->info('Selesai. Masuk dengan hendra@tobarasa.test dan kata sandi rahasia123 bila memakai data contoh.');
})->purpose('Menyiapkan database dan .env');
