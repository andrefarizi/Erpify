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

    private function unit(string $code): int
    {
        return DB::table('units')->where('code', $code)->value('id');
    }

    private function order(float $qty = 5, string $action = 'ajukan'): object
    {
        $this->as('sari')->post('/dokumen/pesanan', ['aksi' => $action, 'doc_date' => today()->toDateString(), 'vendor_id' => DB::table('partners')->where('is_vendor', true)->value('id'), 'lines' => [
            ['product_id' => $this->product('GUL-500'), 'unit_id' => $this->unit('DUS12'), 'qty' => $qty, 'unit_price' => 480000],
        ]])->assertSessionHasNoErrors();

        return $this->last('purchase_orders');
    }

    private function receive(object $order, float $qty, string $action = 'ajukan'): TestResponse
    {
        return $this->as('yusuf')->from('/asal')->post('/dokumen/penerimaan', ['aksi' => $action, 'doc_date' => today()->toDateString(), 'po_id' => $order->id, 'warehouse_id' => DB::table('warehouses')->where('code', 'G1')->value('id'), 'lines' => [
            ['po_line_id' => DB::table('purchase_order_lines')->where('doc_id', $order->id)->value('id'), 'qty' => $qty],
        ]]);
    }

    private function sugar(): string
    {
        return (string) (DB::table('stock_balances')->where('product_id', $this->product('GUL-500'))->sum('qty') + 0);
    }

    public function test_permintaan_sampai_stok_dan_jurnal(): void
    {
        $this->as('yusuf')->post('/dokumen/permintaan', ['aksi' => 'ajukan', 'doc_date' => today()->toDateString(), 'note' => 'Stok menipis', 'lines' => [
            ['product_id' => $this->product('GUL-500'), 'unit_id' => $this->unit('DUS12'), 'qty' => 8],
        ]])->assertSessionHasNoErrors();
        $request = $this->last('purchase_requisitions');
        $this->assertSame('submitted', $request->status);
        $this->assertMatchesRegularExpression('#^PR/MDN/\d{4}/\d{2}/00001$#', $request->number);

        $this->as('rina')->post("/dokumen/permintaan/$request->id/setujui")->assertSessionHasNoErrors();
        $this->as('sari')->get("/dokumen/pesanan/buat?dari=$request->id")->assertOk()->assertSee('Gula aren 500 g')->assertSee('value="8"', false);
        $line = DB::table('purchase_requisition_lines')->where('doc_id', $request->id)->value('id');
        $this->as('sari')->post('/dokumen/pesanan', ['aksi' => 'ajukan', 'doc_date' => today()->toDateString(), 'vendor_id' => DB::table('partners')->where('is_vendor', true)->value('id'), 'lines' => [
            ['product_id' => $this->product('GUL-500'), 'unit_id' => $this->unit('DUS12'), 'qty' => 8, 'unit_price' => 480000, 'requisition_line_id' => $line],
        ]])->assertSessionHasNoErrors();
        $order = $this->last('purchase_orders');
        $this->as('sari')->get("/dokumen/permintaan/$request->id")->assertSee($order->number)->assertDontSee('Buat pesanan');
        $this->as('rina')->post("/dokumen/pesanan/$order->id/setujui")->assertSessionHasNoErrors();

        $this->receive($order, 3)->assertSessionHasNoErrors();
        $this->assertSame('50', $this->sugar()); // 14 + 3 dus isi 12
        $receipt = $this->last('goods_receipts');
        $this->assertEquals(1440000, DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->where(['j.source_type' => 'goods_receipts', 'j.source_id' => $receipt->id])->sum('l.debit'));

        $this->as('yusuf')->get("/dokumen/penerimaan/buat?dari=$order->id")->assertOk()->assertSee('value="5"', false);
        $this->as('yusuf')->post("/dokumen/penerimaan/$receipt->id/batalkan", ['void_reason' => 'Salah kirim'])->assertSessionHasNoErrors();
        $this->assertSame('14', $this->sugar());
    }

    public function test_penerimaan_tidak_boleh_melebihi_pesanan(): void
    {
        $order = $this->order(5);
        $this->receive($order, 1)->assertSessionHasErrors(['aturan' => 'PO belum disetujui atau sudah dibatalkan']);
        $this->as('rina')->post("/dokumen/pesanan/$order->id/setujui");
        $this->receive($order, 6)->assertSessionHasErrors(['aturan' => 'Jumlah diterima melebihi jumlah di PO']);
        $this->receive($order, 0)->assertSessionHasErrors('lines');
        $this->receive($order, -1)->assertSessionHasErrors('lines.0.qty');
        $this->assertSame('14', $this->sugar());
    }

    public function test_pembuat_tidak_bisa_menyetujui_sendiri(): void
    {
        $this->as('rina')->post('/dokumen/permintaan', ['aksi' => 'ajukan', 'doc_date' => today()->toDateString(), 'lines' => [['product_id' => $this->product('GUL-500'), 'unit_id' => $this->unit('PCS'), 'qty' => 1]]]);
        $id = $this->last('purchase_requisitions')->id;
        $this->as('rina')->post("/dokumen/permintaan/$id/setujui")->assertSessionHasErrors('aturan');
        $this->as('hendra')->post("/dokumen/permintaan/$id/setujui")->assertSessionHasNoErrors();
    }

    public function test_draf_bisa_diubah_dan_dihapus_tetapi_yang_diajukan_terkunci(): void
    {
        $order = $this->order(5, 'draf');
        $this->assertNull($order->number);
        $body = ['aksi' => 'draf', 'doc_date' => today()->toDateString(), 'vendor_id' => $order->vendor_id, 'lines' => [['product_id' => $this->product('BRS-005'), 'unit_id' => $this->unit('SAK'), 'qty' => 2.5, 'unit_price' => 68000]]];
        $this->as('sari')->put("/dokumen/pesanan/$order->id", $body)->assertSessionHasNoErrors();
        $this->assertSame([2.5], DB::table('purchase_order_lines')->where('doc_id', $order->id)->pluck('qty')->map(floatval(...))->all());
        $this->as('sari')->post("/dokumen/pesanan/$order->id/ajukan");
        $this->as('sari')->put("/dokumen/pesanan/$order->id", $body)->assertSessionHasErrors('aturan');
        $this->as('sari')->delete("/dokumen/pesanan/$order->id")->assertSessionHasErrors('aturan');

        $draft = $this->order(1, 'draf');
        $this->as('sari')->delete("/dokumen/pesanan/$draft->id")->assertSessionHasNoErrors();
        $this->assertNull(DB::table('purchase_orders')->find($draft->id));
    }

    public function test_isian_yang_salah_ditolak_dengan_pesan_indonesia(): void
    {
        $this->as('sari')->from('/dokumen/pesanan/buat')->post('/dokumen/pesanan', ['doc_date' => today()->addDay()->toDateString(), 'lines' => [['product_id' => 999999, 'unit_id' => $this->unit('SAK'), 'qty' => 'abc', 'unit_price' => -1]]])
            ->assertSessionHasErrors(['doc_date' => 'Tanggal tidak boleh melewati hari ini.', 'vendor_id' => 'Pemasok wajib diisi.', 'lines.0.product_id' => 'Barang yang dipilih tidak ditemukan.', 'lines.0.qty', 'lines.0.unit_price']);
        // satuan yang bukan milik produknya
        $this->as('sari')->from('/x')->post('/dokumen/pesanan', ['doc_date' => today()->toDateString(), 'vendor_id' => DB::table('partners')->where('is_vendor', true)->value('id'), 'lines' => [['product_id' => $this->product('BRS-005'), 'unit_id' => $this->unit('DUS48'), 'qty' => 1, 'unit_price' => 1]]])->assertSessionHasErrors('aturan');
    }
}
