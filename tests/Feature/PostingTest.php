<?php

namespace Tests\Feature;

use App\Finance\Ledger;
use App\Finance\OpenBills;
use App\Support\Modules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Jurnal, stok, dan sisa tagihan yang dibuat database saat dokumen diposting. */
class PostingTest extends TestCase
{
    private function send(string $type, array $data, array $line, string $who = 'hendra'): TestResponse
    {
        return $this->as($who)->from('/x')->post("/dokumen/$type", ['aksi' => 'ajukan', 'data' => $data, 'lines' => [$line]]);
    }

    private function last(string $type): object
    {
        return DB::table('records')->where('type', $type)->orderByDesc('id')->first();
    }

    /** @return Collection<string, float> kode akun => jumlah, debit positif */
    private function journal(int $record): Collection
    {
        return DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')->where(['j.source_type' => 'records', 'j.source_id' => $record])
            ->groupBy('a.code')->selectRaw('a.code, sum(l.debit - l.credit) as total')->pluck('total', 'code')->map(floatval(...));
    }

    private function receive(object $invoice, float $amount, string $how = 'Transfer'): TestResponse
    {
        return $this->send('uang-masuk', ['pelanggan' => $invoice->party, 'tanggal_terima' => today()->toDateString(), 'rekening' => 'BCA Operasional', 'cara_bayar' => $how], ['faktur' => $invoice->number, 'dibayar' => $amount, 'sisa_faktur' => $amount]);
    }

    public function test_uang_masuk_melunasi_faktur_dan_bisa_dibatalkan(): void
    {
        $this->as('hendra');
        $invoice = DB::table('records')->where(['type' => 'faktur', 'status' => 'approved'])->orderByDesc('amount')->first();
        $this->receive($invoice, 1000000)->assertSessionHasNoErrors();
        $this->assertSame(['approved', 'Dibayar sebagian', 1000000.0], [DB::table('records')->find($invoice->id)->status, DB::table('records')->find($invoice->id)->stage, (float) DB::table('records')->find($invoice->id)->paid]);
        $this->receive($invoice, $invoice->amount)->assertSessionHasErrors('aturan'); // melebihi sisanya
        $this->receive($invoice, $invoice->amount - 1000000)->assertSessionHasNoErrors();
        $this->assertSame('posted', DB::table('records')->find($invoice->id)->status);
        $receipt = $this->last('uang-masuk');
        $this->assertEquals(['1110' => $receipt->amount + 0, '1200' => -$receipt->amount], $this->journal($receipt->id)->all());

        $this->as('hendra')->post("/dokumen/uang-masuk/$receipt->id/batalkan", ['void_reason' => 'Salah faktur'])->assertSessionHasNoErrors();
        $this->assertSame('approved', DB::table('records')->find($invoice->id)->status);
        $this->assertEquals(['1110' => 0, '1200' => 0], $this->journal($receipt->id)->all());
    }

    public function test_giro_menunggu_cair(): void
    {
        $this->as('hendra');
        $invoice = DB::table('records')->where(['type' => 'faktur', 'status' => 'approved'])->orderByDesc('amount')->first();
        $this->receive($invoice, 500000, 'Giro')->assertSessionHasNoErrors();
        $receipt = $this->last('uang-masuk');
        $this->assertSame('approved', $receipt->status);
        $this->assertEmpty($this->journal($receipt->id));
    }

    public function test_surat_jalan_mengurangi_stok_dengan_harga_pokok(): void
    {
        $this->as('hendra');
        $doc = Modules::documents()['surat-jalan'];
        $stock = fn () => DB::table('stock_balances as s')->join('products as p', 'p.id', 's.product_id')->join('warehouses as w', 'w.id', 's.warehouse_id')->where(['p.sku' => 'BRS-005', 'w.code' => 'G1'])->first(['s.qty', 's.value']);
        $before = $stock();
        $line = array_fill_keys(array_keys($doc->columns), null);
        $data = array_map(fn ($f) => $f->options() ? array_key_first($f->options()) : ($f->kind === 'date' ? today()->toDateString() : ($f->kind === 'datetime' ? now()->format('Y-m-d\TH:i') : 'Isi')), $doc->fields);
        $this->send('surat-jalan', $data, ['barang' => 'Beras Tanjung 5 kg', 'dipesan' => 10, 'dikirim' => 10, 'satuan' => 'Sak'] + $line)->assertSessionHasNoErrors();
        $row = $this->last('surat-jalan');
        $this->assertEqualsWithDelta($before->qty - 10, $stock()->qty, 0.001);
        $this->assertEqualsWithDelta($before->value - $stock()->value, $this->journal($row->id)['5100'], 0.01);
    }

    public function test_jurnal_umum_harus_seimbang(): void
    {
        $this->as('hendra');
        $post = fn (float $credit) => $this->from('/x')->post('/dokumen/jurnal-umum', ['aksi' => 'ajukan', 'data' => ['tanggal' => today()->toDateString(), 'keterangan' => 'Uji', 'cabang' => 'Medan'], 'lines' => [['akun' => '5350 Beban lain', 'keterangan' => 'Uji', 'debit' => 100000, 'kredit' => 0], ['akun' => '1190 Kas kecil', 'keterangan' => 'Uji', 'debit' => 0, 'kredit' => $credit]]]);
        $post(90000)->assertSessionHasErrors('aturan');
        $post(100000)->assertSessionHasNoErrors();
        $row = $this->last('jurnal-umum');
        $this->assertSame('posted', $row->status);
        $this->assertSame($row->number, DB::table('journal_entries')->where(['source_type' => 'records', 'source_id' => $row->id])->value('number')); // satu nomor untuk dokumen dan jurnalnya
    }

    public function test_data_contoh_saling_cocok(): void
    {
        $this->as('hendra');
        $balance = Ledger::here()->balances('9999-12-31');
        $this->assertEqualsWithDelta($balance['1200'], (new OpenBills('faktur'))->total(), 0.01);
        $this->assertEqualsWithDelta(-$balance['2100'], (new OpenBills('tagihan-pemasok'))->total(), 0.01);
        $this->assertEqualsWithDelta($balance['1300'], DB::table('stock_balances')->sum('value'), 0.01);
        $this->assertEqualsWithDelta(0, $balance->sum(), 0.01);
    }
}
