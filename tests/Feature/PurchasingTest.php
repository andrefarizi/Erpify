<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    private function last(string $table): object
    {
        return DB::table($table)->orderByDesc('id')->first();
    }

    private function product(string $sku): int
    {
        return DB::table('products')->where('sku', $sku)->value('id');
    }

    private function unit(string $name): int
    {
        return DB::table('units')->where('name', $name)->value('id');
    }

    private function order(float $qty = 5, string $action = 'ajukan', array $line = []): object
    {
        $this->as('sari');
        $fields = ['vendor_id' => DB::table('partners')->where('is_vendor', true)->value('id'), 'tanggal_pesanan' => today()->toDateString(), 'perkiraan_tiba' => today()->addWeek()->toDateString(), 'pembayaran' => 'Tempo 30 hari', 'dikirim_ke' => 'Gudang utama'];
        $this->post('/dokumen/pesanan', ['aksi' => $action, 'data' => $fields, 'lines' => [$line + ['barang' => $this->product('GUL-500'), 'satuan' => $this->unit('Dus'), 'jumlah' => $qty, 'harga' => 480000]]])->assertSessionHasNoErrors();

        return $this->last('purchase_orders');
    }

    private function receive(object $order, float $qty): TestResponse
    {
        $this->as('yusuf');

        return $this->from('/asal')->post('/dokumen/penerimaan', ['aksi' => 'ajukan', 'data' => ['pesanan' => $order->number, 'tanggal_terima' => today()->toDateString(), 'warehouse_id' => DB::table('warehouses')->where('code', 'G1')->value('id'), 'note' => 'SJ-1'], 'lines' => [
            ['po_line_id' => DB::table('purchase_order_lines')->where('doc_id', $order->id)->value('id'), 'diterima' => $qty],
        ]]);
    }

    private function sugar(): float
    {
        return (float) DB::table('stock_balances')->where('product_id', $this->product('GUL-500'))->sum('qty');
    }

    public function test_permintaan_sampai_stok_dan_jurnal(): void
    {
        $this->as('yusuf')->post('/dokumen/permintaan', ['aksi' => 'ajukan', 'data' => ['untuk_gudang' => 'Gudang utama', 'dibutuhkan' => today()->addWeek()->toDateString(), 'note' => 'Stok menipis'], 'lines' => [
            ['barang' => $this->product('GUL-500'), 'satuan' => $this->unit('Dus'), 'jumlah' => 8],
        ]])->assertSessionHasNoErrors();
        $request = $this->last('purchase_requisitions');
        $this->assertSame('submitted', $request->status);
        $this->as('yusuf')->post("/dokumen/permintaan/$request->id/setujui")->assertForbidden();
        $this->as('rina')->post("/dokumen/permintaan/$request->id/setujui")->assertSessionHasNoErrors();
        $this->as('sari')->get("/dokumen/pesanan/buat?dari=$request->number")->assertOk()->assertSee('Gula aren 500 g')->assertSee('value="8"', false);

        $order = $this->order(8, line: ['requisition_line_id' => DB::table('purchase_requisition_lines')->where('doc_id', $request->id)->value('id')]);
        $this->as('sari')->get("/dokumen/permintaan/$request->id")->assertSee($order->number);
        $this->as('dimas')->post("/dokumen/pesanan/$order->id/setujui")->assertSessionHasNoErrors();
        $this->assertSame('approved', DB::table('purchase_orders')->find($order->id)->status);

        $this->receive($order, 3)->assertSessionHasNoErrors();
        $this->assertSame(50.0, $this->sugar()); // 14 + 3 dus isi 12
        $receipt = $this->last('goods_receipts');
        $this->assertEquals(1440000, DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->where(['j.source_type' => 'goods_receipts', 'j.source_id' => $receipt->id])->sum('l.debit'));
        $this->as('yusuf')->get("/dokumen/penerimaan/buat?dari=$order->number")->assertOk()->assertSee('value="5 dus"', false);
        $this->as('bagus')->post("/dokumen/penerimaan/$receipt->id/batalkan", ['void_reason' => 'Salah kirim'])->assertSessionHasNoErrors();
        $this->assertSame(14.0, $this->sugar());
    }

    public function test_pesanan_di_atas_lima_puluh_juta_butuh_direktur(): void
    {
        $order = $this->order(120); // Rp63.936.000 dengan PPN
        $this->as('hendra')->post("/dokumen/pesanan/$order->id/setujui")->assertSessionHasErrors(['aturan' => 'Dokumen ini sedang menunggu keputusan Manajer pembelian.']);
        $this->as('dimas')->post("/dokumen/pesanan/$order->id/setujui")->assertSessionHas('ok', 'Pesanan Anda setujui. Berikutnya menunggu Direktur.');
        $this->assertSame('submitted', DB::table('purchase_orders')->find($order->id)->status);
        $this->as('hendra')->post("/dokumen/pesanan/$order->id/setujui")->assertSessionHasNoErrors();
        $this->assertSame('approved', DB::table('purchase_orders')->find($order->id)->status);
    }

    public function test_penerimaan_tidak_boleh_melebihi_pesanan(): void
    {
        $order = $this->order(5);
        $this->as('dimas')->post("/dokumen/pesanan/$order->id/setujui");
        $this->receive($order, 6)->assertSessionHasErrors(['aturan' => 'Jumlah diterima melebihi jumlah di PO']);
        $this->receive($order, 0)->assertSessionHasErrors('lines');
        $this->receive($order, -1)->assertSessionHasErrors('lines.0.diterima');
        $this->assertSame(14.0, $this->sugar());
    }

    public function test_draf_bisa_diubah_dan_dihapus_tetapi_yang_diajukan_terkunci(): void
    {
        $order = $this->order(5, 'draf');
        $this->assertNull($order->number);
        $body = ['aksi' => 'draf', 'data' => ['vendor_id' => $order->vendor_id, 'tanggal_pesanan' => today()->toDateString(), 'perkiraan_tiba' => today()->toDateString(), 'pembayaran' => 'Tempo 30 hari', 'dikirim_ke' => 'Gudang utama'], 'lines' => [['barang' => $this->product('BRS-005'), 'satuan' => $this->unit('Sak'), 'jumlah' => 2.5, 'harga' => 68000]]];
        $this->as('sari')->put("/dokumen/pesanan/$order->id", $body)->assertSessionHasNoErrors();
        $this->assertSame([2.5], DB::table('purchase_order_lines')->where('doc_id', $order->id)->pluck('qty')->map(floatval(...))->all());
        $this->as('sari')->post("/dokumen/pesanan/$order->id/ajukan");
        $this->as('sari')->put("/dokumen/pesanan/$order->id", $body)->assertSessionHasErrors('aturan');
        $this->as('sari')->delete("/dokumen/pesanan/$order->id")->assertSessionHasErrors('aturan');
        $draft = $this->order(1, 'draf');
        $this->as('sari')->delete("/dokumen/pesanan/$draft->id")->assertSessionHasNoErrors();
        $this->assertNull(DB::table('purchase_orders')->find($draft->id));
    }
}
