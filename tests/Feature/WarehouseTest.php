<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    private function stock(string $sku, string $warehouse): float
    {
        return (float) DB::table('stock_balances as s')->join('products as p', 'p.id', 's.product_id')->join('warehouses as w', 'w.id', 's.warehouse_id')->where(['p.sku' => $sku, 'w.code' => $warehouse])->value('s.qty');
    }

    public function test_transfer_dan_stok_kurang(): void
    {
        $this->as('yusuf');
        $w = DB::table('warehouses')->pluck('id', 'code');
        $sugar = DB::table('products')->where('sku', 'GUL-500')->value('id');
        $send = fn ($qty, $to = 'G2') => $this->as('yusuf')->from('/x')->post('/dokumen/transfer', ['aksi' => 'ajukan', 'data' => ['warehouse_id' => $w['G1'], 'to_warehouse_id' => $w[$to], 'tanggal_kirim' => today()->toDateString(), 'sopir' => 'Joko Santoso'], 'lines' => [['barang' => $sugar, 'jumlah' => $qty]]]);
        $send(1, 'G1')->assertSessionHasErrors('data.to_warehouse_id');
        $send(4)->assertSessionHasNoErrors();
        $id = DB::table('stock_transfers')->max('id');
        $this->as('yusuf')->post("/dokumen/transfer/$id/selesaikan")->assertSessionHasNoErrors();
        $this->assertSame([10.0, 4.0], [$this->stock('GUL-500', 'G1'), $this->stock('GUL-500', 'G2')]);
        $send(20);
        $id = DB::table('stock_transfers')->max('id');
        $this->as('yusuf')->from('/x')->post("/dokumen/transfer/$id/selesaikan")->assertSessionHasErrors(['aturan' => 'Stok GUL-500 tidak cukup: tersedia 10, diminta 20']);
    }

    public function test_penyesuaian_disetujui_dua_orang_lalu_mengubah_stok(): void
    {
        $this->as('yusuf');
        $body = ['aksi' => 'ajukan', 'data' => ['warehouse_id' => DB::table('warehouses')->where('code', 'G1')->value('id'), 'reason' => 'Selisih opname', 'account_id' => DB::table('accounts')->where('code', '5351')->value('id')]];
        $rice = DB::table('products')->where('sku', 'BRS-005')->value('id');
        $cost = DB::table('stock_balances')->where(['product_id' => $rice, 'warehouse_id' => $body['data']['warehouse_id']])->value(DB::raw('value / qty'));
        $this->from('/x')->post('/dokumen/penyesuaian', $body + ['lines' => [['barang' => $rice, 'perubahan' => 2]]])->assertSessionHasErrors('lines'); // barang bertambah wajib punya nilai
        $this->as('yusuf')->post('/dokumen/penyesuaian', $body + ['lines' => [['barang' => $rice, 'perubahan' => -4]]])->assertSessionHasNoErrors();
        $id = DB::table('stock_adjustments')->max('id');
        $this->as('bagus')->post("/dokumen/penyesuaian/$id/setujui")->assertSessionHasNoErrors();
        $this->assertSame(120.0, $this->stock('BRS-005', 'G1'));
        $this->as('rina')->post("/dokumen/penyesuaian/$id/setujui")->assertSessionHasNoErrors();
        $this->assertSame(116.0, $this->stock('BRS-005', 'G1'));
        $this->assertEqualsWithDelta(-4 * $cost, DB::table('stock_movements')->where(['source_type' => 'stock_adjustments', 'source_id' => $id])->value('value'), 0.01);
    }
}
