<?php

return [
    'title' => 'Pembelian', 'icon' => 'shopping-cart', 'color' => 'bg-modul-kuning', 'order' => 10, 'pinned' => true,
    'about' => 'Belanja, persetujuan, dan kiriman yang ditunggu.',
    'documents' => [
        'permintaan' => [
            'table' => 'purchase_requisitions', 'lines' => 'purchase_requisition_lines', 'flow' => 'approval',
            'title' => 'Permintaan pembelian', 'menu' => 'Permintaan', 'one' => 'permintaan',
            'about' => 'Kebutuhan barang dari gudang atau bagian lain, sebelum dipesan ke pemasok.',
            'party' => '(select name from users where id = d.created_by)', 'party_label' => 'Diminta oleh',
            'fields' => ['note' => 'Alasan?|text'],
            'line' => ['product_id', 'unit_id', 'qty'],
            'next' => ['pesanan', 'Buat pesanan', 'Permintaan disetujui. Pilih pemasok, lalu buat pesanan pembelian.'],
            'void' => 'Permintaan tidak bisa dipakai lagi untuk membuat pesanan.',
        ],
        'pesanan' => [
            'table' => 'purchase_orders', 'lines' => 'purchase_order_lines', 'flow' => 'approval',
            'title' => 'Pesanan pembelian', 'one' => 'pesanan',
            'about' => 'Pesanan resmi ke pemasok. Biasanya dibuat dari permintaan yang sudah disetujui.',
            'party' => '(select name from partners where id = d.vendor_id)', 'party_label' => 'Pemasok',
            'total' => '(select sum(round(qty * unit_price, 2)) from purchase_order_lines where doc_id = d.id)', 'total_label' => 'Total sebelum PPN',
            'fields' => ['vendor_id' => 'Pemasok|id:vendors', 'note' => 'Catatan?|text'],
            'line' => ['product_id', 'unit_id', 'qty', 'unit_price'],
            'next' => ['penerimaan', 'Terima barang', 'Terima barang di gudang saat kiriman tiba.'],
            'void' => 'Pemasok perlu diberi tahu secara terpisah.',
        ],
        'penerimaan' => [
            'table' => 'goods_receipts', 'lines' => 'goods_receipt_lines', 'flow' => 'posting',
            'title' => 'Penerimaan barang', 'one' => 'penerimaan',
            'about' => 'Barang yang benar-benar datang. Stok dan jurnal bertambah setelah diposting.',
            'party' => '(select p.name from purchase_orders o join partners p on p.id = o.vendor_id where o.id = d.po_id)', 'party_label' => 'Pemasok',
            'total' => '(select sum(round(l.qty * o.unit_price, 2)) from goods_receipt_lines l join purchase_order_lines o on o.id = l.po_line_id where l.doc_id = d.id)', 'total_label' => 'Nilai barang',
            'fields' => ['warehouse_id' => 'Gudang|id:warehouses', 'note' => 'No. surat jalan pemasok?|text'],
            'line' => ['po_line_id', 'qty'],
            'void' => 'Stok akan dikeluarkan lagi dan jurnalnya dibalik.',
        ],
    ],
];
