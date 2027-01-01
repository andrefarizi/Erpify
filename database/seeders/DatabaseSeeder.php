<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Data contoh untuk dicoba di komputer sendiri. Semua akun memakai kata sandi: rahasia123 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh diisi di server produksi.');
        }

        DB::transaction(fn () => $this->call([CompanySeeder::class, MasterSeeder::class, RecordSeeder::class, TradeSeeder::class, StockSeeder::class, PeopleSeeder::class, FinanceSeeder::class, PipelineSeeder::class, TimelineSeeder::class]));
    }
}
