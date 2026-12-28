<?php

return [
    'title' => 'Gudang', 'icon' => 'building-warehouse', 'color' => 'bg-modul-hijau', 'order' => 20, 'pinned' => true,
    'about' => 'Stok, pergerakan, dan tugas gudang.',
    'links' => [
        ['Stok', 'stock', 'stock.view', 'stok*'],
        ['Umur stok', 'stock.aging', 'stock.view', 'umur-stok'],
    ],
    'documents' => [
        'transfer' => [
            'table' => 'stock_transfers', 'lines' => 'stock_transfer_lines', 'flow' => 'posting',
            'title' => 'Transfer stok', 'menu' => 'Transfer', 'one' => 'transfer',
            'about' => 'Memindahkan barang antar gudang tanpa mengubah nilai persediaan.',
            'party' => '(select a.name || \' ke \' || b.name from warehouses a, warehouses b where a.id = d.warehouse_id and b.id = d.to_warehouse_id)', 'party_label' => 'Rute',
            'fields' => ['warehouse_id' => 'Dari gudang|id:warehouses', 'to_warehouse_id' => 'Ke gudang|id:all_warehouses', 'note' => 'Catatan?|text'],
            'line' => ['product_id', 'qty'],
            'void' => 'Barang dikembalikan ke gudang asal.',
        ],
        'penyesuaian' => [
            'table' => 'stock_adjustments', 'lines' => 'stock_adjustment_lines', 'flow' => 'posting',
            'title' => 'Penyesuaian stok', 'menu' => 'Penyesuaian', 'one' => 'penyesuaian',
            'about' => 'Untuk selisih opname, barang rusak, pemakaian sendiri, dan saldo awal.',
            'party' => 'd.reason', 'party_label' => 'Alasan',
            'total' => '(select sum(value) from stock_movements where source_type = \'stock_adjustments\' and source_id = d.id)', 'total_label' => 'Perubahan nilai stok',
            'fields' => ['warehouse_id' => 'Gudang|id:warehouses', 'account_id' => 'Akun lawan|id:accounts', 'reason' => 'Alasan|text'],
            'line' => ['product_id', 'qty', 'value'],
            'void' => 'Perubahan stok dan jurnalnya akan dibalik.',
        ],
    ],
];
