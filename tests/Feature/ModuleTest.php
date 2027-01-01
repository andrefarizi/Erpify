<?php

namespace Tests\Feature;

use App\Documents\DocumentType;
use App\Support\Field;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Menguji semua modul dari config/modules, jadi modul baru ikut teruji tanpa menulis tes baru. */
class ModuleTest extends TestCase
{
    /** @return array<string, DocumentType> */
    private function records(): array
    {
        return array_filter(Modules::documents(), fn (DocumentType $d) => $d->isRecord && ! isset($d->config['page']));
    }

    private function value(Field $f, string $key): mixed
    {
        $options = $f->options();

        return match (true) {
            $key === 'barang' || $key === 'bahan' => 'Kopi Sidikalang 250 g',
            $options !== null => array_key_first($options),
            $f->kind === 'date' => today()->toDateString(),
            $f->kind === 'datetime' => today()->format('Y-m-d').'T08:30',
            $f->isNumber() => 1,
            default => $f->example ?: 'Isi',
        };
    }

    private function form(DocumentType $doc, array $more = []): array
    {
        $this->as('hendra'); // pilihan isian dibaca per perusahaan
        $line = [];
        foreach ($doc->lineForm as $c) {
            $field = $doc->columns[$c->key] ?? $c->field;
            $field && $line[$c->key] = $this->value($field, $c->key);
        }

        return array_replace_recursive(['aksi' => 'ajukan', 'data' => $this->values($doc->fields), 'lines' => [$line]], $more);
    }

    /** @param array<string, Field> $fields */
    private function values(array $fields): array
    {
        return $fields ? array_combine(array_keys($fields), array_map($this->value(...), $fields, array_keys($fields))) : [];
    }

    private function last(string $type): object
    {
        return DB::table('records')->where('type', $type)->orderByDesc('id')->first();
    }

    public function test_pengaturan_semua_modul_masuk_akal(): void
    {
        $prefixes = [];
        foreach (Modules::all() as $slug => $module) {
            $this->assertFileExists(resource_path("icons/{$module['icon']}.svg"), $slug);
        }
        foreach (Modules::documents() as $type => $doc) {
            $this->assertNotContains($doc->config['prefix'], $prefixes, "$type memakai awalan nomor yang sudah dipakai");
            $prefixes[] = $doc->config['prefix'];
            foreach (array_filter($doc->chain) as $step) {
                $this->assertArrayHasKey($step, Modules::documents(), "$type: langkah $step tidak ada");
            }
            foreach ($doc->next['buttons'] as $target) {
                if (str_starts_with($target, 'buat:')) {
                    $this->assertArrayHasKey(substr($target, 5), Modules::documents(), "$type: tombol menuju jenis yang tidak ada");
                }
            }
        }
    }

    public function test_setiap_jenis_dokumen_bisa_dibuat_dan_diputuskan(): void
    {
        // Pembayaran butuh faktur yang nilainya pas, diuji sendiri di PostingTest.
        foreach (array_diff_key($this->records(), ['uang-masuk' => 1, 'pembayaran' => 1, 'jurnal-umum' => 1]) as $type => $doc) {
            $this->as('hendra')->from('/x')->post("/dokumen/$type", $form = $this->form($doc))->assertSessionHasNoErrors();
            $row = $this->last($type);
            $this->assertStringStartsWith($doc->config['prefix'].'/MDN/', (string) $row->number, $type);
            $this->assertSame(1, DB::table('record_lines')->where('doc_id', $row->id)->count(), $type);
            if ($row->status === 'submitted') {
                DB::table('approval_steps')->where(['table_name' => 'records', 'row_id' => $row->id])->delete(); // urutan persetujuan diuji terpisah
                $this->as('hendra')->from('/x')->post("/dokumen/$type/$row->id/setujui")->assertSessionHasErrors(['aturan' => 'Dokumen buatan sendiri harus diputuskan oleh orang lain.']);
                DB::table('role_permissions')->insertOrIgnore(['company_id' => 1, 'role_id' => DB::table('roles')->where('name', 'Manajer pembelian')->value('id'), 'permission_code' => "$type.approve"]);
                $this->as('dimas')->from('/x')->post("/dokumen/$type/$row->id/setujui")->assertSessionHasNoErrors();
                $this->assertContains($this->last($type)->status, ['approved', 'posted'], $type);
            }
            $this->as('hendra')->get("/dokumen/$type/$row->id")->assertOk()->assertSee($row->number);
        }
    }

    public function test_dokumen_berikutnya_menyalin_isian_dan_tercatat_di_perjalanan(): void
    {
        $this->as('hendra');
        $quote = DB::table('records')->where(['type' => 'penawaran', 'status' => 'posted'])->orderByDesc('id')->first();
        $this->as('hendra')->get("/dokumen/pesanan-penjualan/buat?dari=$quote->number")->assertOk()->assertSee($quote->number)->assertSee($quote->party);
        $this->as('hendra')->get('/dokumen/pesanan-penjualan/buat?dari=TIDAK-ADA')->assertNotFound();
        $doc = Modules::documents()['pesanan-penjualan'];
        $this->as('hendra')->post('/dokumen/pesanan-penjualan', $this->form($doc, ['dari' => $quote->number, 'data' => ['dari_penawaran' => $quote->number]]))->assertSessionHasNoErrors();
        $order = $this->last('pesanan-penjualan');
        $this->assertSame($quote->number, $order->source);
        $this->as('hendra')->get("/dokumen/penawaran/$quote->id")->assertSee($order->number);
        $this->as('hendra')->get("/dokumen/pesanan-penjualan/$order->id")->assertSee($quote->number);
    }

    public function test_isian_dokumen_umum_diperiksa(): void
    {
        $doc = Modules::documents()['bbm'];
        $post = fn (array $change) => $this->as('hendra')->from('/x')->post('/dokumen/bbm', array_replace_recursive($this->form($doc), $change));
        $post(['data' => ['kendaraan' => 'BK 9999 ZZ']])->assertSessionHasErrors('data.kendaraan');
        $post(['data' => ['spbu' => ['x']]])->assertSessionHasErrors('data.spbu');
        $post(['lines' => [0 => ['liter' => 'abc']]])->assertSessionHasErrors('lines.0.liter');
        $this->as('hendra')->from('/x')->post('/dokumen/bbm', ['lines' => 'x'] + $this->form($doc))->assertSessionHasErrors('lines');
        $post(['data' => ['spbu' => '<script>alert(1)</script>']])->assertSessionHasNoErrors();
        $this->as('hendra')->get('/dokumen/bbm/'.$this->last('bbm')->id)->assertDontSee('<script>alert(1)', false);
    }

    public function test_data_induk_umum_tersimpan_dan_dipakai_di_formulir(): void
    {
        $master = Modules::masters()['kendaraan'];
        $this->as('hendra');
        $body = $this->values($master->fields);
        $this->post('/data/kendaraan', ['name' => 'BK 1 AA'] + $body)->assertSessionHasNoErrors();
        $id = DB::table('entries')->where(['type' => 'kendaraan', 'name' => 'BK 1 AA'])->value('id');
        $this->as('hendra')->get("/data/kendaraan/$id")->assertOk()->assertSee('BK 1 AA');
        $this->as('hendra')->get('/dokumen/bbm/buat')->assertSee('BK 1 AA');
        $this->as('hendra')->post("/data/kendaraan/$id/status", ['alasan' => 'Dijual'])->assertSessionHasNoErrors();
        $this->as('hendra')->get('/dokumen/bbm/buat')->assertDontSee('BK 1 AA');
        $this->as('hendra')->get("/data/peralatan/$id")->assertNotFound();
    }
}
