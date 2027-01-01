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
        $this->post('/masuk', ['email' => 'dimas@tobarasa.id', 'password' => 'salah'])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->post('/masuk', ['email' => 'DIMAS@tobarasa.id', 'password' => 'rahasia123'])->assertRedirect('/cabang');
        $this->get('/')->assertRedirect('/cabang');
        $this->get('/cabang')->assertOk()->assertSee('Medan')->assertSee('Pematangsiantar');
        $this->post('/cabang', ['branch_id' => 999])->assertForbidden();
        $this->post('/cabang', ['branch_id' => 1])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Dimas Prakoso');
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->get('/')->assertRedirect('/masuk');
    }

    public function test_semua_halaman_terbuka_untuk_direktur(): void
    {
        $this->as('hendra');
        $urls = ['/', '/persetujuan', '/notifikasi', '/profil', '/cari', '/cari?q=kopi', '/cari?q=%25', '/modul', '/kasir', '/perusahaan', '/hak-akses', '/nomor-dokumen', '/riwayat', '/alur-persetujuan', '/alur-persetujuan/pesanan', ...array_map(fn ($m) => "/modul/$m", array_keys(Modules::all()))];
        foreach (Modules::documents() as $type => $doc) {
            if (! isset($doc->config['page'])) {
                $id = DB::table($doc->table)->when($doc->isRecord, fn ($q) => $q->where('type', $type))->orderByDesc('id')->value('id');
                array_push($urls, "/dokumen/$type", "/dokumen/$type?q=100%25", "/dokumen/$type/buat", "/dokumen/$type/$id", "/dokumen/$type/$id?tab=riwayat", "/dokumen/$type/$id/cetak");
            }
        }
        foreach (Modules::masters() as $type => $master) {
            array_push($urls, "/data/$type", "/data/$type?q=a", "/data/$type/tambah", "/data/$type/".DB::table($master->table)->where($master->where())->value('id'));
        }
        foreach ($urls as $url) {
            $this->assertSame(200, $this->as('hendra')->followingRedirects()->get($url)->status(), $url);
        }
    }

    public function test_hak_akses_dijaga_di_server(): void
    {
        foreach (['/hak-akses', '/riwayat', '/data/produk/tambah', '/dokumen/penyesuaian', '/dokumen/cuti'] as $url) {
            $this->as('sari')->get($url)->assertForbidden();
        }
        $this->as('sari')->get('/modul/sdm')->assertOk()->assertSee('Klaim')->assertDontSee('Hadir hari ini'); // hanya boleh memutuskan klaim
        foreach (['/modul/keuangan', '/dokumen/faktur', '/data/kendaraan', '/dokumen/transfer/buat'] as $url) {
            $this->as('putri')->get($url)->assertForbidden();
        }
        $this->as('putri')->get('/cari?q=INV')->assertOk()->assertDontSee('INV/MDN');
        $this->as('sari', 'Pematangsiantar')->get('/')->assertRedirect('/cabang'); // cabang yang bukan haknya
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
        $id = fn (string $name) => User::where('email', "$name@tobarasa.id")->value('id');
        $this->as('hendra')->post('/data/pengguna/'.$id('sari').'/status', ['alasan' => 'Pindah bagian'])->assertSessionHasNoErrors();
        $this->as('sari')->get('/')->assertRedirect('/masuk');
        $this->as('hendra')->post('/data/pengguna/'.$id('hendra').'/status', ['alasan' => 'x'])->assertSessionHasErrors('aturan');
    }

    public function test_alamat_dan_isian_ngawur_tidak_membuat_error(): void
    {
        $this->as('hendra');
        foreach (['/dokumen/pesanan?q[]=1', '/dokumen/pesanan?tab[]=1', '/data/produk?q[]=1', '/dokumen/pesanan?page=-5', '/dokumen/pesanan?bulan=ngawur', '/riwayat?hari=-9&data=x:y'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/dokumen/pesanan/99999999999999999999')->assertNotFound();
        $line = ['barang' => 1, 'satuan' => 1, 'jumlah' => 1];
        foreach ([['barang' => ['1']], ['barang' => '99999999999999999999'], ['jumlah' => 0], ['jumlah' => 'abc']] as $bad) {
            $this->post('/dokumen/permintaan', ['data' => ['note' => 'x'], 'lines' => [$bad + $line]])->assertSessionHasErrors('lines.0.'.key($bad));
        }
        $this->post('/data/produk', ['name' => '<script>alert(1)</script>'])->assertSessionHasErrors();
    }
}
