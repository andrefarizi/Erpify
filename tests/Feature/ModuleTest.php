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
        return array_filter(Modules::documents(), fn (DocumentType $d) => $d->isRecord);
    }

    private function value(Field $f): mixed
    {
        return match (true) {
            $f->options() !== null => array_key_first($f->options()),
            $f->kind === 'date' => today()->addWeek()->toDateString(),
            $f->kind === 'datetime' => today()->format('Y-m-d').'T08:30',
            $f->isNumber() => 3,
            default => $f->examples[0] ?? 'Isi',
        };
    }

    private function form(DocumentType $doc, array $more = []): array
    {
        $this->as('rina'); // pilihan isian dibaca per perusahaan

        return $more + ['aksi' => 'ajukan', 'doc_date' => today()->toDateString(), 'data' => array_map($this->value(...), $doc->fields), 'lines' => [array_map($this->value(...), $doc->columns), array_fill_keys(array_keys($doc->columns), '')]];
    }

    private function last(string $type): object
    {
        return DB::table('records')->where('type', $type)->orderByDesc('id')->first();
    }

    public function test_pengaturan_semua_modul_masuk_akal(): void
    {
        $prefixes = ['PR', 'PO', 'GRN', 'ADJ', 'TRF', 'JV'];
        foreach (Modules::all() as $slug => $module) {
            $this->assertFileExists(resource_path("icons/{$module['icon']}.svg"), $slug);
        }
        foreach ($this->records() as $type => $doc) {
            $this->assertArrayHasKey($doc->config['party'], $doc->fields, $type);
            $this->assertNotContains($doc->config['prefix'], $prefixes, "$type memakai awalan nomor yang sudah dipakai");
            $prefixes[] = $doc->config['prefix'];
            if (isset($doc->config['total'])) {
                foreach (preg_split('/[*+-]/', $doc->config['total']) as $key) {
                    $this->assertArrayHasKey($key, $doc->columns, "$type: total memakai kolom yang tidak ada");
                }
            }
            for ($seen = [], $d = $doc; $d->next; $d = Modules::documents()[$d->next[0]]) {
                $this->assertArrayHasKey($d->next[0], Modules::documents(), $type);
                $this->assertNotContains($d->type, $seen, "$type: langkah berikutnya berputar");
                $seen[] = $d->type;
            }
        }
    }

    public function test_setiap_jenis_dokumen_bisa_dibuat_sampai_selesai(): void
    {
        foreach ($this->records() as $type => $doc) {
            $this->as('rina')->post("/dokumen/$type", $this->form($doc))->assertSessionHasNoErrors();
            $row = $this->last($type);
            $this->assertStringStartsWith($doc->config['prefix'].'/MDN/', $row->number, $type);
            $this->assertSame(1, DB::table('record_lines')->where('doc_id', $row->id)->count(), "$type: baris kosong ikut tersimpan");
            if ($doc->flow === 'approval') {
                $this->as('rina')->post("/dokumen/$type/$row->id/setujui")->assertSessionHasErrors('aturan');
                $this->as('hendra')->post("/dokumen/$type/$row->id/setujui")->assertSessionHasNoErrors();
                $this->as('rina')->post("/dokumen/$type/$row->id/selesaikan")->assertSessionHasNoErrors();
            }
            $this->assertSame('posted', $this->last($type)->status, $type);
            $this->as('hendra')->get("/dokumen/$type/$row->id")->assertOk()->assertSee($row->number)->assertSee($doc->labels['posted']);
            if ($doc->next) {
                $this->as('hendra')->get("/dokumen/{$doc->next[0]}/buat?dari=$row->id")->assertOk()->assertSee($row->number);
            }
        }
    }

    public function test_dokumen_berikutnya_menyalin_isian_dan_tercatat_di_perjalanan(): void
    {
        $doc = Modules::documents()['penawaran'];
        $this->as('rina')->post('/dokumen/penawaran', $this->form($doc));
        $quote = $this->last('penawaran');
        $this->as('rina')->get("/dokumen/pesanan-penjualan/buat?dari=$quote->id")->assertNotFound(); // belum disetujui
        $this->as('hendra')->post("/dokumen/penawaran/$quote->id/setujui");
        $this->as('rina')->get("/dokumen/pesanan-penjualan/buat?dari=$quote->id")->assertOk()->assertSee('value="3"', false);
        $this->as('rina')->get("/dokumen/tiket/buat?dari=$quote->id")->assertNotFound(); // bukan langkah berikutnya

        $this->as('rina')->post('/dokumen/pesanan-penjualan', $this->form(Modules::documents()['pesanan-penjualan'], ['dari' => $quote->id]))->assertSessionHasNoErrors();
        $order = $this->last('pesanan-penjualan');
        $this->assertSame($quote->id, $order->source_id);
        $this->as('hendra')->get("/dokumen/penawaran/$quote->id")->assertSee($order->number)->assertDontSee('Buat pesanan');
        $this->as('hendra')->get("/dokumen/pesanan-penjualan/$order->id")->assertSee($quote->number);
    }

    public function test_total_dihitung_di_server(): void
    {
        $doc = Modules::documents()['penggajian'];
        $form = $this->form($doc);
        $form['lines'][0] = ['gaji' => 4000000, 'tunjangan' => 500000, 'potongan' => 150000] + $form['lines'][0];
        $this->as('rina')->post('/dokumen/penggajian', $form)->assertSessionHasNoErrors();
        $this->assertEquals(4350000, $this->last('penggajian')->amount);
    }

    public function test_isian_dokumen_umum_diperiksa(): void
    {
        $doc = Modules::documents()['bbm'];
        $post = fn (array $change) => $this->as('rina')->from('/x')->post('/dokumen/bbm', array_replace_recursive($this->form($doc), $change));
        $post(['data' => ['kendaraan' => 'BK 9999 ZZ']])->assertSessionHasErrors(['data.kendaraan' => 'Kendaraan yang dipilih tidak tersedia.']);
        $post(['data' => ['odometer' => -1]])->assertSessionHasErrors('data.odometer');
        $post(['data' => ['spbu' => ['x']]])->assertSessionHasErrors('data.spbu');
        $post(['lines' => [0 => ['liter' => 'abc']]])->assertSessionHasErrors('lines.0.liter');
        $post(['lines' => 'x'])->assertSessionHasErrors('lines');
        $this->as('rina')->post('/dokumen/bbm', ['data' => ['spbu' => '<script>alert(1)</script>']] + $this->form($doc));
        $this->as('hendra')->get('/dokumen/bbm')->assertDontSee('<script>alert(1)', false);
    }

    public function test_draf_diubah_dibatalkan_dan_terkunci_sesudah_diajukan(): void
    {
        $doc = Modules::documents()['tiket'];
        $this->as('rina')->post('/dokumen/tiket', $this->form($doc, ['aksi' => 'draf']));
        $row = $this->last('tiket');
        $this->assertNull($row->number);
        $this->as('rina')->get("/dokumen/tiket/$row->id/ubah")->assertOk()->assertSee('Mesin giling macet');
        $this->as('rina')->put("/dokumen/tiket/$row->id", array_replace_recursive($this->form($doc), ['data' => ['masalah' => 'Sudah diganti']]))->assertSessionHasNoErrors();
        $this->as('rina')->put("/dokumen/tiket/$row->id", $this->form($doc))->assertSessionHasErrors('aturan');
        $this->as('hendra')->post("/dokumen/tiket/$row->id/setujui");
        $this->as('hendra')->post("/dokumen/tiket/$row->id/batalkan", ['void_reason' => 'Salah pelanggan'])->assertSessionHasNoErrors();
        $this->as('hendra')->get("/dokumen/tiket/$row->id")->assertSee('Salah pelanggan');
        $this->as('hendra')->get("/dokumen/klaim/$row->id")->assertNotFound(); // jenis lain dengan id yang sama
    }

    public function test_data_induk_umum_tersimpan_dan_dipakai_di_formulir(): void
    {
        $this->as('rina')->post('/data/kendaraan', ['code' => 'KDR-099', 'name' => 'BK 1 AA', 'tipe' => 'Truk', 'daya_angkut' => 5000, 'stnk' => '2027-01-01', 'servis' => 1000, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->as('rina')->from('/x')->post('/data/kendaraan', ['code' => 'KDR-099', 'name' => 'Ganda', 'tipe' => 'Truk', 'daya_angkut' => 1, 'stnk' => '2027-01-01', 'servis' => 1])->assertSessionHasErrors('aturan');
        $id = DB::table('entries')->where('code', 'KDR-099')->value('id');
        $this->as('rina')->get("/data/kendaraan/$id")->assertOk()->assertSee('Truk');
        $this->as('rina')->get('/dokumen/bbm/buat')->assertSee('BK 1 AA');
        $this->as('rina')->put("/data/kendaraan/$id", ['code' => 'KDR-099', 'name' => 'BK 1 AA', 'tipe' => 'Truk', 'daya_angkut' => 5000, 'stnk' => '2027-01-01', 'servis' => 1000])->assertSessionHasNoErrors();
        $this->as('rina')->get('/dokumen/bbm/buat')->assertDontSee('BK 1 AA'); // nonaktif
        $this->as('rina')->get("/data/peralatan/$id")->assertNotFound();
    }

    public function test_layar_kasir_memakai_harga_dari_database(): void
    {
        $this->as('putri');
        $id = DB::table('products')->where('sku', 'KOP-250')->value('id');
        $pay = fn (array $more = []) => $this->as('putri')->from('/kasir')->post('/kasir', $more + ['mesin' => 'Kasir 1', 'bayar' => 'Tunai', 'diterima' => 100000, 'items' => [$id => 2]]);
        $pay(['items' => [$id => 2], 'harga' => 1])->assertSessionHasNoErrors();
        $sale = $this->last('transaksi');
        $this->assertEquals([64000, 'posted', 'Pelanggan umum'], [$sale->amount, $sale->status, $sale->party]);
        $this->as('putri')->withSession(['done' => $sale->id])->get('/kasir')->assertSee('Rp36.000')->assertSee($sale->number);
        $pay(['diterima' => 60000])->assertSessionHasErrors(['diterima' => 'Uang diterima kurang dari Rp64.000.']);
        $pay(['items' => []])->assertSessionHasErrors('items');
        $pay(['items' => ['abc' => 1]])->assertSessionHasErrors('items');
        $pay(['items' => [$id => 0]])->assertSessionHasErrors();
        $pay(['items' => [999999 => 1]])->assertSessionHasErrors('items');
        $pay(['bayar' => 'QRIS', 'diterima' => null])->assertSessionHasNoErrors();
        $this->as('sari')->get('/kasir')->assertForbidden();
    }
}
