<?php

namespace Database\Seeders;

use App\Documents\DocumentType;
use App\Http\Middleware\SetTenant;
use App\Support\Modules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Semua data contoh dibuat dalam hitungan detik. Di sini jamnya disesuaikan dengan tanggal dokumennya,
 * supaya riwayat, lama persetujuan, dan "menunggu 2 jam" terbaca wajar.
 */
class TimelineSeeder extends Seeder
{
    /** Jam kerja pertama tiap baris, tersebar dari 08.05 sampai 12.45. */
    private const START = "(%s::date + time '08:05' + ((%s * 37) %% 280) * interval '1 minute')";

    public function run(): void
    {
        $tables = array_unique(array_map(fn (DocumentType $d) => $d->table, array_values(Modules::documents())));
        // Bulan sebelumnya sudah tutup buku.
        DB::table('companies')->update(['books_closed_until' => Sample::today()->startOfMonth()->subDay()]);
        $edits = $this->edits();
        DB::statement('set constraints all immediate'); // jurnal yang tidak seimbang ketahuan di sini
        foreach ([...$tables, 'audit_logs', 'stock_movements', 'journal_entries'] as $table) {
            DB::statement("alter table $table disable trigger user");
        }
        foreach ($tables as $table) {
            DB::update("update $table set created_at = ".sprintf(self::START, 'doc_date', 'id'));
            // Diajukan 7 menit setelah dibuat, diputuskan 1 sampai 9 jam kemudian, diselesaikan menyusul.
            DB::update("update audit_logs a set created_at = least(now(), d.created_at + case when a.action = 'INSERT' then interval '0' when a.new_data->>'status' = 'submitted' then interval '7 minutes'
                when a.new_data->>'status' in ('approved', 'rejected') then interval '7 minutes' + (1 + a.row_id % 9) * interval '53 minutes' else interval '10 hours' end)
                from $table d where a.table_name = ? and a.row_id = d.id", [$table]);
            DB::update('update approval_steps s set due_at = d.created_at + interval \'1 day\' from '.$table.' d where s.table_name = ? and s.row_id = d.id and s.due_at is not null', [$table]);
        }
        DB::update('update audit_logs set created_at = ? where table_name <> all (?)', [Sample::today()->startOfYear()->setTime(8, 30), '{'.implode(',', $tables).'}']);
        foreach ($edits as $id => $time) {
            DB::table('audit_logs')->where('id', $id)->update(['created_at' => $time]);
        }
        DB::update("update stock_movements set created_at = moved_on + time '14:00'");
        DB::update("update journal_entries set created_at = entry_date + time '14:00'");
        foreach ([...$tables, 'audit_logs', 'stock_movements', 'journal_entries'] as $table) {
            DB::statement("alter table $table enable trigger user");
        }
    }

    /** Beberapa perubahan data induk dan pengaturan di hari terakhir. @return array<int, Carbon> id audit_logs => waktunya */
    private function edits(): array
    {
        $users = DB::table('users')->pluck('id', 'name');
        $company = DB::table('companies')->value('id');
        $json = fn (string $table, string $column, string $name, string $key, string $value) => DB::update("update $table set data = jsonb_set(data, ?, ?::jsonb) where $column = ?", ['{'.$key.'}', $value, $name]);
        $edits = [
            [0, '09:12', 'Maria Simbolon', fn () => $json('products', 'sku', 'KOP-250', 'harga_jual_eceran', '32000')], [1, '15:40', 'Sari Nasution', fn () => $json('partners', 'name', 'CV Teh Simalungun', 'rekening_bank', '"BRI, 0336 01 004512"')],
            [1, '11:05', 'Rina Siregar', fn () => $json('partners', 'name', 'Toko Amanah', 'batas_kredit', '80000000')], [2, '14:45', 'Yusuf Lubis', fn () => $json('products', 'sku', 'GUL-500', 'rak_utama', '"B-04"')], [3, '10:20', 'Maria Simbolon', fn () => $json('warehouses', 'name', 'Gudang utama', 'telepon', '"061 4551 202"')],
            [0, '10:40', 'Hendra Lim', fn () => DB::table('role_permissions')->insert(['role_id' => DB::table('roles')->where('name', 'Staf gudang')->value('id'), 'permission_code' => 'stock_transfers.approve'])],
            [1, '16:10', 'Hendra Lim', fn () => DB::update("update approval_flows set steps = jsonb_set(steps, '{1,min}', '50000000') || '[]'::jsonb, is_active = true where doc_type = 'pesanan'")],
            [2, '09:30', 'Hendra Lim', fn () => $json('users', 'name', 'Nadia Purba', 'bagian', '"Keuangan"')], [4, '13:15', 'Hendra Lim', fn () => DB::table('number_formats')->insert(['doc_type' => 'INV', 'prefix' => 'INV', 'yearly' => false])],
        ];
        $out = [];
        foreach ($edits as [$back, $time, $who, $change]) {
            SetTenant::use($company, $users[$who]);
            $change();
            $out[DB::table('audit_logs')->max('id')] = Sample::today()->subDays($back)->setTimeFromTimeString($time);
        }

        return $out;
    }
}
