<?php

namespace Tests\Feature;

use App\Finance\Ledger;
use App\Finance\OpenBills;
use App\Notifications\PaymentReminder;
use App\Reports\Report;
use App\Support\Spreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Hutang, piutang, kas dan bank, rekonsiliasi, tutup buku, dan semua laporan. */
class FinanceTest extends TestCase
{
    private function bank(string $name = 'Mandiri Penjualan'): int
    {
        return DB::table('entries')->where(['type' => 'rekening', 'name' => $name])->value('id');
    }

    private function open(string $text): int
    {
        return DB::table('bank_mutations')->where('description', $text)->whereNull('record_id')->value('id');
    }

    private function balance(string $code): float
    {
        return Ledger::here()->balances(today()->toDateString())[$code] ?? 0.0;
    }

    /** Mencatat ketiga mutasi contoh yang belum punya pasangan. */
    private function match(): void
    {
        $bank = $this->bank();
        $this->post("/rekonsiliasi/$bank/{$this->open('BIAYA ADM')}/catat", ['akun' => '5350', 'keterangan' => 'Biaya administrasi'])->assertSessionHasNoErrors();
        $this->post("/rekonsiliasi/$bank/{$this->open('BUNGA')}/catat", ['akun' => '4900', 'keterangan' => 'Bunga'])->assertSessionHasNoErrors();
        $invoice = DB::table('records')->where(['type' => 'faktur', 'party' => 'Warung Bu Tini', 'amount' => 2800000])->first();
        $this->post("/rekonsiliasi/$bank/{$this->open('SETORAN TUNAI')}/pasangkan", ['pasangan' => "tagihan:$invoice->id"])->assertSessionHasNoErrors();
        $this->assertSame('posted', DB::table('records')->find($invoice->id)->status);
    }

    public function test_semua_laporan_bisa_dibuka_dan_diunduh(): void
    {
        $this->as('hendra')->get('/laporan')->assertOk();
        foreach (array_keys(array_merge(...array_values(Report::ALL))) as $slug) {
            foreach (['', '?banding=1', '?bulan=2026-11', '?bulan=salah&cabang=999'] as $query) {
                $this->get("/laporan/$slug$query")->assertOk();
            }
            $content = $this->get("/laporan/$slug/unduh?bulan=2026-12")->assertOk()->getContent();
            file_put_contents($path = tempnam(sys_get_temp_dir(), 'tes'), $content);
            $this->assertNotEmpty(Spreadsheet::read(new UploadedFile($path, 'a.xlsx', test: true)));
            unlink($path);
        }
        $this->get('/laporan/tidak-ada')->assertNotFound();
        foreach (['/hutang', '/hutang?tab=semua', '/hutang?tab=jadwal', '/hutang/unduh', '/piutang', '/piutang?tab=semua&q=toko', '/piutang/unduh', '/kas-bank', '/jurnal', '/jurnal?tab=Manual', '/jurnal?bulan=semua&q=tutup'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_angka_laporan_saling_cocok(): void
    {
        $this->as('hendra');
        $this->get('/laporan/neraca?bulan=2026-12')->assertSee('Neraca seimbang')->assertSee('7.648.000.000');
        $this->get('/laporan/laba-rugi?bulan=2026-12')->assertSee('180.180.000')->assertSee('2.370.000.000');
        $this->get('/laporan/penjualan-produk?bulan=2026-12')->assertSee('2.418.600.000'); // sama dengan Penjualan di laba rugi
        $this->get('/laporan/penjualan-pelanggan?bulan=2026-12')->assertSee('2.418.600.000');
        $this->get('/laporan/buku-besar?akun=1300&bulan=2026-12')->assertSee('3.906.200.000');
    }

    public function test_halaman_keuangan_mengikuti_hak_akses(): void
    {
        $this->as('bona');
        foreach (['/hutang', '/kas-bank', '/rekonsiliasi', '/jurnal', '/laporan/tutup-buku', '/laporan/neraca'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/kas-bank/pindah')->assertForbidden();
        $this->post('/hutang/bayar')->assertForbidden();
    }

    public function test_pindah_antar_rekening(): void
    {
        $this->as('hendra');
        [$bca, $bri] = [$this->balance('1110'), $this->balance('1130')];
        $data = ['dari' => 'BCA Operasional', 'ke' => 'BRI Gaji', 'jumlah' => 'Rp5.000.000', 'tanggal' => today()->toDateString()];
        $this->post('/kas-bank/pindah', $data)->assertSessionHasNoErrors();
        $this->assertEquals([$bca - 5e6, $bri + 5e6], [$this->balance('1110'), $this->balance('1130')]);
        $this->post('/kas-bank/pindah', ['jumlah' => '999.000.000.000'] + $data)->assertSessionHasErrors('jumlah');
        $this->post('/kas-bank/pindah', ['ke' => 'BCA Operasional'] + $data)->assertSessionHasErrors('ke');
    }

    public function test_bayar_beberapa_tagihan_membuat_satu_pembayaran_per_pemasok(): void
    {
        $this->as('hendra');
        $bills = (new OpenBills('tagihan-pemasok'))->rows->whereIn('party', ['CV Kopi Sidikalang', 'CV Kemasan Prima']);
        $before = DB::table('records')->where('type', 'pembayaran')->count();
        $this->post('/hutang/bayar', ['tagihan' => $bills->pluck('id')->all(), 'rekening' => 'BCA Operasional', 'tanggal_bayar' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame($before + 2, DB::table('records')->where('type', 'pembayaran')->count());
        $this->assertEquals($bills->sum('rest'), DB::table('records')->where('type', 'pembayaran')->orderByDesc('id')->limit(2)->pluck('amount')->sum());
        $this->post('/hutang/bayar', ['rekening' => 'BCA Operasional', 'tanggal_bayar' => today()->toDateString()])->assertSessionHasErrors('tagihan');
    }

    public function test_pengingat_hanya_dikirim_ke_yang_terlambat(): void
    {
        Notification::fake();
        $this->as('hendra');
        DB::update("update partners set data = data || '{\"email\": \"toko@contoh.id\"}' where name in ('Koperasi Harapan', 'Kedai Kopi Lintong')");
        $this->post('/piutang/ingatkan', ['pelanggan' => ['Koperasi Harapan', 'Kedai Kopi Lintong']])->assertSessionHasNoErrors(); // yang kedua tidak punya tunggakan
        Notification::assertSentOnDemandTimes(PaymentReminder::class, 1);
    }

    public function test_rekonsiliasi_sampai_selesai(): void
    {
        $this->as('hendra');
        $bank = $this->bank();
        $this->get('/rekonsiliasi')->assertOk()->assertSee('Kemungkinan dari Warung Bu Tini')->assertSee('Rp2.850.000');
        $this->post("/rekonsiliasi/$bank/selesai")->assertSessionHasErrors('aturan');
        $book = $this->balance('1120');
        $this->match();
        $this->assertEquals($book + 2850000, $this->balance('1120'));
        $this->get("/rekonsiliasi?rekening=$bank")->assertSee('Semua sudah cocok');
        $this->post("/rekonsiliasi/$bank/selesai")->assertRedirect(route('cash'));
    }

    public function test_unggah_mutasi_mencocokkan_otomatis_dan_tidak_dobel(): void
    {
        $this->as('hendra');
        $bank = $this->bank('BCA Operasional');
        $this->post('/kas-bank/pindah', ['dari' => 'BCA Operasional', 'ke' => 'BRI Gaji', 'jumlah' => '1.234.500', 'tanggal' => '2026-12-28']);
        $csv = "Rekening BCA;;;\nTanggal;Keterangan;Debit;Kredit\n28/12/2026;TRSF KE BRI;1.234.500,00;\n29/12/2026;SETORAN;;77.000\n";
        $send = fn (string $text) => $this->post("/rekonsiliasi/$bank/unggah", ['berkas' => UploadedFile::fake()->createWithContent('mutasi.csv', $text)]);
        $send($csv)->assertSessionHas('ok', '2 mutasi baru, 1 langsung cocok.');
        $send($csv)->assertSessionHas('ok', 'Semua mutasi di berkas ini sudah pernah diunggah.');
        $this->assertEquals([-1234500, 77000], DB::table('bank_mutations')->where('bank_id', $bank)->orderBy('id')->pluck('amount')->map(floatval(...))->all());
        $send("Nama;Alamat\nA;B\n")->assertSessionHasErrors('berkas');
        $send("Tanggal;Keterangan;Nilai\n31/02/2026;X;5\n")->assertSessionHasErrors('berkas');
    }

    public function test_tutup_buku_mengunci_bulan_dan_memindah_laba(): void
    {
        $this->as('hendra');
        $this->get('/laporan/tutup-buku')->assertOk()->assertSee('Tutup buku Desember 2026')->assertSee('Rekening Mandiri Penjualan belum cocok');
        $this->post('/laporan/tutup-buku')->assertSessionHasErrors('aturan');
        $this->match();
        $retained = $this->balance('3200');
        $this->post('/laporan/tutup-buku')->assertSessionHasNoErrors()->assertRedirect(route('reports'));
        $this->assertSame('2026-12-31', DB::table('companies')->value('books_closed_until'));
        $this->assertEqualsWithDelta($retained - 180180000 - 50000, $this->balance('3200'), 1); // laba Desember ditambah bunga, dikurangi biaya administrasi
        $this->get('/laporan/laba-rugi?bulan=2026-12')->assertSee('180.230.000'); // jurnal penutup tidak mengosongkan laporannya
        $this->get('/laporan/neraca?bulan=2026-12')->assertSee('Neraca seimbang');
        $this->from('/kas-bank')->post('/kas-bank/pindah', ['dari' => 'BCA Operasional', 'ke' => 'BRI Gaji', 'jumlah' => '1.000', 'tanggal' => '2026-12-30'])->assertSessionHasErrors('aturan');

        $this->get('/laporan/tutup-buku')->assertSee('Penyusutan aset Januari belum dihitung');
        $used = $this->balance('1590');
        $this->post('/laporan/tutup-buku/penyusutan')->assertSessionHasNoErrors();
        $this->post('/laporan/tutup-buku/penyusutan');
        $this->assertEquals($used - DB::table('records')->where('type', 'jurnal-umum')->orderByDesc('id')->value('amount'), $this->balance('1590')); // hanya sekali
        $this->post('/laporan/tutup-buku')->assertSessionHasErrors('aturan'); // Januari belum berakhir
    }
}
