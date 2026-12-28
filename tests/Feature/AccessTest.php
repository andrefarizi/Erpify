<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_masuk_pilih_cabang_dan_keluar(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->post('/masuk', ['email' => 'rina@tobarasa.test', 'password' => 'salah'])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->post('/masuk', ['email' => 'RINA@tobarasa.test', 'password' => 'rahasia123'])->assertRedirect('/cabang');
        $this->get('/')->assertRedirect('/cabang');
        $this->get('/cabang')->assertOk()->assertSee('Medan')->assertSee('Pematangsiantar');
        $this->post('/cabang', ['branch_id' => 999])->assertForbidden();
        $this->post('/cabang', ['branch_id' => 1])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Rina Siregar');
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->get('/')->assertRedirect('/masuk');
    }

    public function test_semua_halaman_terbuka_untuk_direktur(): void
    {
        $id = fn (string $table) => DB::table($table)->value('id');
        $this->as('hendra');
        $urls = ['/', '/stok', '/stok?q=kopi&menipis=1', '/stok/'.$id('products'), '/umur-stok', '/jurnal', '/jurnal/'.$id('journal_entries'), '/neraca-saldo', '/pemeriksaan-data', '/riwayat', '/pengguna', '/hak-akses', '/dokumen/penyesuaian/'.$id('stock_adjustments')];
        foreach (Modules::documents() as $type => $doc) {
            array_push($urls, "/dokumen/$type", "/dokumen/$type?q=100%25&status=draft", "/dokumen/$type/buat");
        }
        foreach (Modules::masters() as $type => $master) {
            array_push($urls, "/data/$type", "/data/$type?q=a", "/data/$type/tambah", "/data/$type/".DB::table($master->table)->where($master->where())->value('id'));
        }
        array_push($urls, '/persetujuan', '/cari', '/cari?q=kopi', '/cari?q=%25', '/modul', '/kasir', ...array_map(fn ($m) => "/modul/$m", array_keys(Modules::all())));
        foreach ($urls as $url) {
            $this->assertSame(200, $this->as('hendra')->get($url)->status(), $url);
        }
    }

    public function test_hak_akses_dijaga_di_server(): void
    {
        $this->as('sari')->get('/jurnal')->assertForbidden();
        $this->as('sari')->get('/pengguna')->assertForbidden();
        $this->as('sari')->get('/data/produk/tambah')->assertForbidden();
        $this->as('sari')->get('/dokumen/penyesuaian')->assertForbidden();
        $this->as('rina')->get('/dokumen/transfer/buat')->assertForbidden();
        $this->as('sari')->get('/modul/keuangan')->assertOk()->assertDontSee('Neraca saldo');
        $this->as('putri')->get('/modul/keuangan')->assertForbidden();
        $this->as('putri')->get('/dokumen/faktur')->assertForbidden();
        $this->as('putri')->get('/data/kendaraan')->assertForbidden();
        $this->as('putri')->get('/cari?q=INV')->assertOk()->assertDontSee('INV/MDN');
        // cabang yang bukan haknya
        $this->as('sari', 'Pematangsiantar')->get('/')->assertRedirect('/cabang');
    }

    public function test_dokumen_cabang_lain_tidak_terlihat(): void
    {
        $this->as('hendra');
        $id = DB::table('stock_adjustments')->value('id');
        $this->as('hendra', 'Pematangsiantar')->get("/dokumen/penyesuaian/$id")->assertNotFound();
        $this->as('hendra', 'Pematangsiantar')->post("/dokumen/penyesuaian/$id/batalkan", ['void_reason' => 'x'])->assertNotFound();
    }

    public function test_pengguna_nonaktif_langsung_keluar(): void
    {
        $this->as('hendra')->post('/pengguna/'.User::where('email', 'sari@tobarasa.test')->value('id').'/status')->assertSessionHasNoErrors();
        $this->as('sari')->get('/')->assertRedirect('/masuk');
        $this->as('hendra')->post('/pengguna/'.User::where('email', 'hendra@tobarasa.test')->value('id').'/status')->assertSessionHasErrors('aturan');
    }

    public function test_kelola_peran_dan_data_induk(): void
    {
        $this->as('hendra')->post('/hak-akses', ['name' => 'Auditor'])->assertSessionHasNoErrors();
        $role = DB::table('roles')->where('name', 'Auditor')->value('id');
        $this->as('hendra')->put("/hak-akses/$role", ['codes' => ['journals.view']])->assertSessionHasNoErrors();
        $this->as('hendra')->put('/hak-akses/'.DB::table('roles')->where('name', 'Direktur')->value('id'), ['codes' => ['journals.view']])->assertSessionHasErrors('aturan');
        $this->as('hendra')->post('/pengguna', ['name' => 'Tio', 'email' => 'tio@tobarasa.test', 'password' => 'katasandi10', 'role_id' => $role])->assertSessionHasNoErrors();
        $this->as('tio')->get('/jurnal')->assertOk();
        $this->as('tio')->get('/stok')->assertForbidden();

        $unit = DB::table('units')->where('code', 'PCS')->value('id');
        $this->as('hendra')->from('/x')->post('/data/produk', ['sku' => 'KOP-250', 'name' => 'Ganda', 'min_stock' => 0, 'price' => 1000, 'unit_id' => $unit])->assertSessionHasErrors('aturan');
        $this->as('hendra')->post('/data/produk', ['sku' => 'TEH-100', 'name' => '<script>alert(1)</script>', 'min_stock' => 0, 'price' => 1000, 'is_active' => 1, 'unit_id' => $unit])->assertSessionHasNoErrors();
        $this->as('hendra')->get('/data/produk')->assertDontSee('<script>alert(1)', false);
        $this->as('hendra')->get('/dokumen/pesanan/buat')->assertDontSee('<script>alert(1)', false);
        $id = DB::table('products')->where('sku', 'TEH-100')->value('id');
        $this->as('hendra')->post("/data/produk/$id/satuan", ['unit_id' => DB::table('units')->where('code', 'DUS12')->value('id'), 'factor' => 12])->assertSessionHasNoErrors();
    }

    public function test_alamat_dan_isian_ngawur_tidak_membuat_error(): void
    {
        $this->as('hendra');
        foreach (['/dokumen/pesanan?q[]=1', '/dokumen/pesanan?status[]=1', '/stok?q[]=1', '/data/produk?q[]=1', '/dokumen/pesanan?page=-5'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/dokumen/pesanan/99999999999999999999')->assertNotFound();
        $this->get('/neraca-saldo?sampai=abc')->assertRedirect();

        $line = ['product_id' => 1, 'unit_id' => 1, 'qty' => 1];
        foreach ([['product_id' => ['1']], ['product_id' => '99999999999999999999'], ['qty' => 0], ['qty' => '1e30'], ['qty' => 'abc']] as $bad) {
            $this->post('/dokumen/permintaan', ['doc_date' => today()->toDateString(), 'note' => 'x', 'lines' => [$bad + $line]])->assertSessionHasErrors('lines.0.'.key($bad));
        }
        foreach (['1900-01-01', '9999-12-31', 'besok'] as $date) {
            $this->post('/dokumen/permintaan', ['doc_date' => $date, 'note' => 'x', 'lines' => [$line]])->assertSessionHasErrors('doc_date');
        }
    }
}
