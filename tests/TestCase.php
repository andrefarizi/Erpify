<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    private static bool $ready = false;

    /** Database uji dibuat ulang sekali, lalu setiap tes dibatalkan perubahannya. */

    protected function setUpTraits()
    {
        if (! self::$ready) {
            $name = config('database.connections.pgsql.database');
            config(['database.connections.pgsql_owner.database' => 'postgres']);
            DB::connection('pgsql_owner')->statement("drop database if exists \"$name\" with (force)");
            DB::connection('pgsql_owner')->statement("create database \"$name\"");
            DB::purge('pgsql_owner');
            config(['database.connections.pgsql_owner.database' => $name]);
            Artisan::call('migrate', ['--database' => 'pgsql_owner', '--force' => true]);
            Artisan::call('db:seed', ['--database' => 'pgsql_owner', '--force' => true]);
            DB::purge('pgsql_owner');
            self::$ready = true;
        }

        return parent::setUpTraits();
    }

    /** Masuk sebagai pengguna contoh dan membuka cabang Medan. */
    protected function as(string $name, string $branch = 'Medan'): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs(User::where('email', "$name@tobarasa.test")->firstOrFail());
        DB::select("select set_config('app.company_id', '1', false)");
        $id = DB::table('branches')->where('name', $branch)->value('id');

        return $this->withSession(['company_id' => 1, 'branch_id' => $id, 'company' => 'PT Toba Rasa Grosir', 'branch' => $branch]);
    }
}
