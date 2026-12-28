<?php

/*
| Semua dokumen memakai satu controller dan satu set halaman. Yang berbeda hanya data di bawah ini.
| 'party' dan 'total' adalah potongan SQL dengan alias tabel d.
*/

$status = ['draft' => 'Draf', 'submitted' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'posted' => 'Diposting', 'void' => 'Batal'];

return [
    'permintaan' => [
        'table' => 'purchase_requisitions', 'lines' => 'purchase_requisition_lines', 'module' => 'Pembelian', 'color' => 'bg-modul-pembelian',
        'title' => 'Permintaan pembelian', 'menu' => 'Permintaan', 'one' => 'permintaan', 'flow' => 'approval', 'status' => $status,
        'about' => 'Kebutuhan barang dari gudang atau bagian lain, sebelum dipesan ke pemasok.',
        'party' => '(select name from users where id = d.created_by)', 'party_label' => 'Diminta oleh', 'total' => 'null::numeric',
        'fields' => ['note' => ['Alasan', 'text', 'nullable|string|max:500']],
        'line' => ['product_id', 'unit_id', 'qty'],
        'void' => 'Permintaan tidak bisa dipakai lagi untuk membuat pesanan.',
    ],
    'pesanan' => [
        'table' => 'purchase_orders', 'lines' => 'purchase_order_lines', 'module' => 'Pembelian', 'color' => 'bg-modul-pembelian',
        'title' => 'Pesanan pembelian', 'menu' => 'Pesanan pembelian', 'one' => 'pesanan', 'flow' => 'approval', 'status' => $status,
        'about' => 'Pesanan resmi ke pemasok. Biasanya dibuat dari permintaan yang sudah disetujui.',
        'party' => '(select name from partners where id = d.vendor_id)', 'party_label' => 'Pemasok',
        'total' => '(select sum(round(qty * unit_price, 2)) from purchase_order_lines where doc_id = d.id)', 'total_label' => 'Total sebelum PPN',
        'fields' => ['vendor_id' => ['Pemasok', 'vendors', 'bail|required|integer|exists:partners,id'], 'note' => ['Catatan', 'text', 'nullable|string|max:500']],
        'line' => ['product_id', 'unit_id', 'qty', 'unit_price'],
        'void' => 'Pemasok perlu diberi tahu secara terpisah.',
    ],
    'penerimaan' => [
        'table' => 'goods_receipts', 'lines' => 'goods_receipt_lines', 'module' => 'Pembelian', 'color' => 'bg-modul-gudang',
        'title' => 'Penerimaan barang', 'menu' => 'Penerimaan barang', 'one' => 'penerimaan', 'flow' => 'posting', 'status' => $status,
        'about' => 'Barang yang benar-benar datang. Stok dan jurnal bertambah setelah diposting.',
        'party' => '(select p.name from purchase_orders o join partners p on p.id = o.vendor_id where o.id = d.po_id)', 'party_label' => 'Pemasok',
        'total' => '(select sum(round(l.qty * o.unit_price, 2)) from goods_receipt_lines l join purchase_order_lines o on o.id = l.po_line_id where l.doc_id = d.id)', 'total_label' => 'Nilai barang',
        'fields' => ['warehouse_id' => ['Gudang', 'warehouses', 'bail|required|integer|exists:warehouses,id'], 'note' => ['No. surat jalan pemasok', 'text', 'nullable|string|max:500']],
        'line' => ['po_line_id', 'qty'],
        'void' => 'Stok akan dikeluarkan lagi dan jurnalnya dibalik.',
    ],
    'transfer' => [
        'table' => 'stock_transfers', 'lines' => 'stock_transfer_lines', 'module' => 'Gudang', 'color' => 'bg-modul-gudang',
        'title' => 'Transfer stok', 'menu' => 'Transfer', 'one' => 'transfer', 'flow' => 'posting', 'status' => $status,
        'about' => 'Memindahkan barang antar gudang tanpa mengubah nilai persediaan.',
        'party' => '(select a.name || \' ke \' || b.name from warehouses a, warehouses b where a.id = d.warehouse_id and b.id = d.to_warehouse_id)', 'party_label' => 'Rute', 'total' => 'null::numeric',
        'fields' => ['warehouse_id' => ['Dari gudang', 'warehouses', 'bail|required|integer|exists:warehouses,id'], 'to_warehouse_id' => ['Ke gudang', 'all_warehouses', 'bail|required|integer|exists:warehouses,id|different:warehouse_id'], 'note' => ['Catatan', 'text', 'nullable|string|max:500']],
        'line' => ['product_id', 'qty'],
        'void' => 'Barang dikembalikan ke gudang asal.',
    ],
    'penyesuaian' => [
        'table' => 'stock_adjustments', 'lines' => 'stock_adjustment_lines', 'module' => 'Gudang', 'color' => 'bg-modul-gudang',
        'title' => 'Penyesuaian stok', 'menu' => 'Penyesuaian', 'one' => 'penyesuaian', 'flow' => 'posting', 'status' => $status,
        'about' => 'Untuk selisih opname, barang rusak, pemakaian sendiri, dan saldo awal.',
        'party' => 'd.reason', 'party_label' => 'Alasan',
        'total' => '(select sum(value) from stock_movements where source_type = \'stock_adjustments\' and source_id = d.id)', 'total_label' => 'Perubahan nilai stok',
        'fields' => ['warehouse_id' => ['Gudang', 'warehouses', 'bail|required|integer|exists:warehouses,id'], 'account_id' => ['Akun lawan', 'accounts', 'bail|required|integer|exists:accounts,id'], 'reason' => ['Alasan', 'text', 'required|string|max:200']],
        'line' => ['product_id', 'qty', 'value'],
        'void' => 'Perubahan stok dan jurnalnya akan dibalik.',
    ],
];
