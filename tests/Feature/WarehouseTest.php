<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    private function ids(): array
    {
        $this->as('yusuf');

        return [DB::table('warehouses')->pluck('id', 'code'), DB::table('products')->pluck('id', 'sku'), DB::table('accounts')->where('code', '5920')->value('id')];
    }

    public function test_transfer_dan_stok_kurang(): void
    {
        [$w, $p] = $this->ids();
        $send = fn ($qty, $to = 'G2') => $this->as('yusuf')->from('/x')->post('/dokumen/transfer', ['aksi' => 'ajukan', 'doc_date' => today()->toDateString(), 'warehouse_id' => $w['G1'], 'to_warehouse_id' => $w[$to], 'lines' => [['product_id' => $p['GUL-500'], 'qty' => $qty]]]);
        $send(20)->assertSessionHasErrors(['aturan' => 'Stok GUL-500 tidak cukup: tersedia 14, diminta 20']);
        $send(1, 'G1')->assertSessionHasErrors('to_warehouse_id');
        $send(4)->assertSessionHasNoErrors();
        $this->assertEquals([10, 4], [DB::table('stock_balances')->where(['product_id' => $p['GUL-500'], 'warehouse_id' => $w['G1']])->value('qty'), DB::table('stock_balances')->where(['product_id' => $p['GUL-500'], 'warehouse_id' => $w['G2']])->value('qty')]);
        $this->as('yusuf')->get("/stok/{$p['GUL-500']}?gudang={$w['G2']}")->assertOk()->assertSee('TRF/MDN');
    }

    public function test_penyesuaian_tambah_wajib_nilai_dan_kurang_memakai_rata_rata(): void
    {
        [$w, $p, $account] = $this->ids();
        $send = fn (array $line) => $this->as('yusuf')->from('/x')->post('/dokumen/penyesuaian', ['aksi' => 'ajukan', 'doc_date' => today()->toDateString(), 'warehouse_id' => $w['G1'], 'account_id' => $account, 'reason' => 'Opname', 'lines' => [$line + ['product_id' => $p['BRS-005']]]]);
        $send(['qty' => 2])->assertSessionHasErrors('lines');
        $send(['qty' => 0])->assertSessionHasErrors('lines.0.qty');
        $send(['qty' => -4])->assertSessionHasNoErrors();
        $this->assertEquals(-272000, DB::table('stock_movements')->orderByDesc('id')->value('value'));
        $this->as('hendra')->get('/neraca-saldo')->assertOk()->assertSee('Rp272.000');
    }
}
