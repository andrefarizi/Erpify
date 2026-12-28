#!/usr/bin/env bash
# Menguji semua berkas .sql di folder ini di database sementara. Jalankan: ./test.sh
# Butuh psql yang bisa masuk sebagai superuser (atur lewat PGHOST, PGUSER, dan seterusnya bila perlu).
set -euo pipefail
cd "$(dirname "$0")"
export PGDATABASE=erpify_schema_test PGOPTIONS='-c client_min_messages=warning'
dropdb --if-exists --force "$PGDATABASE"
createdb "$PGDATABASE"
trap 'dropdb --force "$PGDATABASE"' EXIT
sql() { psql -X -q -o /dev/null -v ON_ERROR_STOP=1 "$@"; }

cat [0-9]*.sql | sql -1
sql <<'SQL'
-- Dijalankan sebagai pemilik: dua perusahaan untuk menguji isolasi data.
insert into companies (code, name) values ('A', 'PT A'), ('B', 'PT B');
insert into users (email, name, password) values ('a@x.id', 'Ani', 'h'), ('b@x.id', 'Budi', 'h');
insert into branches (company_id, code, name) values (1, 'MDN', 'Medan'), (2, 'JKT', 'Jakarta');
insert into roles (company_id, name) values (1, 'Admin'), (2, 'Admin');
insert into user_roles (company_id, user_id, role_id) values (1, 1, 1), (2, 2, 2);

create function expect_error(q text, pattern text) returns void language plpgsql as $$
begin
  begin
    execute q;
    set constraints all immediate;
  exception when others then
    if sqlerrm !~* pattern then raise exception 'Error tidak sesuai untuk [%]: %', q, sqlerrm; end if;
    return;
  end;
  raise exception 'Seharusnya gagal: %', q;
end $$;

create function expect_eq(label text, actual anyelement, expected anyelement) returns void language plpgsql as $$
begin
  if actual is distinct from expected then raise exception '%: dapat %, seharusnya %', label, actual, expected; end if;
end $$;
SQL

# Semua uji di bawah berjalan sebagai aplikasi, user 1 di perusahaan 1.
as_app="set role erpify_app; select set_config('app.company_id', '1', false), set_config('app.user_id', '1', false) \\g /dev/null"

sql <<SQL
$as_app
insert into units (code, name) values ('PCS', 'Pieces'), ('DUS', 'Dus');
insert into products (sku, name) values ('KOPI', 'Kopi'), ('GULA', 'Gula');
insert into product_units (product_id, unit_id, factor) values (1, 1, 1), (1, 2, 12), (2, 1, 1);
insert into warehouses (branch_id, code, name) values (1, 'G1', 'Gudang 1'), (1, 'G2', 'Gudang 2');
insert into partners (code, name, is_vendor) values ('V1', 'Vendor', true);
insert into accounts (code, name, type) values
  ('1300', 'Persediaan', 'asset'), ('2110', 'Barang diterima belum ditagih', 'liability'),
  ('5900', 'Selisih nilai stok', 'expense'), ('3100', 'Ekuitas saldo awal', 'equity');
insert into posting_accounts (purpose, account_id) values ('inventory', 1), ('grni', 2), ('inventory_variance', 3);

-- PR -> PO -> penerimaan
insert into purchase_requisitions (branch_id, doc_date) values (1, '2026-12-01');
select expect_error('update purchase_requisitions set status = ''submitted''', 'belum punya baris');
insert into purchase_requisition_lines (doc_id, product_id, unit_id, qty) values (1, 1, 2, 10);
update purchase_requisitions set status = 'submitted';
select expect_eq('nomor PR', (select number from purchase_requisitions), 'PR/MDN/2026/12/00001');
update purchase_requisitions set status = 'approved';

insert into purchase_orders (branch_id, doc_date, vendor_id) values (1, '2026-12-02', 1);
insert into purchase_order_lines (doc_id, requisition_line_id, product_id, unit_id, qty, unit_price) values (1, 1, 1, 2, 10, 120000);
insert into goods_receipts (branch_id, doc_date, po_id, warehouse_id) values (1, '2026-12-03', 1, 1);
insert into goods_receipt_lines (doc_id, po_line_id, qty) values (1, 1, 6);
select expect_error('update goods_receipts set status = ''posted''', 'PO belum disetujui');
select expect_error('update purchase_orders set status = ''approved''', 'tidak bisa berubah');
update purchase_orders set status = 'submitted';
update purchase_orders set status = 'approved';
update goods_receipts set status = 'posted';
select expect_eq('stok 6 dus = 72 pcs', (select (qty, value)::text from stock_balances), '(72.0000,720000.00)');
select expect_eq('jurnal penerimaan',
  (select string_agg(format('%s:%s:%s', account_id, debit, credit), ' ' order by account_id) from journal_lines),
  '1:720000.00:0.00 2:0.00:720000.00');

-- Dokumen yang sudah disetujui terkunci
select expect_error('update purchase_orders set note = ''x''', 'tidak bisa diedit');
select expect_error('update purchase_order_lines set qty = 99', 'masih draft');
select expect_error('insert into purchase_order_lines (doc_id, product_id, unit_id, qty, unit_price) values (1, 1, 1, 1, 1)', 'masih draft');
select expect_error('delete from purchase_order_lines', 'masih draft');
select expect_error('delete from purchase_orders', 'tidak bisa dihapus');
select expect_error('insert into goods_receipts (branch_id, doc_date, po_id, warehouse_id, status) values (1, ''2026-12-03'', 1, 1, ''posted'')', 'harus berstatus draft');
select expect_error('update purchase_orders set status = ''void'', void_date = ''2026-12-05'', void_reason = ''x''', 'sudah punya penerimaan');

-- Penerimaan tidak boleh melebihi PO
insert into goods_receipts (branch_id, doc_date, po_id, warehouse_id) values (1, '2026-12-04', 1, 1);
insert into goods_receipt_lines (doc_id, po_line_id, qty) select max(id), 1, 5 from goods_receipts;
select expect_error('update goods_receipts set status = ''posted'' where status = ''draft''', 'melebihi');
delete from goods_receipts where status = 'draft';
select expect_eq('baris draft ikut terhapus', (select count(*) from goods_receipt_lines), 1::bigint);

-- Buku besar tidak bisa diubah, dan jurnal wajib seimbang
select expect_error('update stock_movements set qty = 1', 'permission denied');
select expect_error('insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id) values (1, 1, 1, 1, 1, ''2026-12-03'', ''x'', 1)', 'permission denied');
select expect_error('update stock_balances set qty = 1', 'permission denied');
select expect_error('delete from journal_lines', 'permission denied');
select expect_error('delete from audit_logs', 'permission denied');
select expect_error('update product_units set factor = 2', 'permission denied');
select expect_error('insert into journal_entries (branch_id, entry_date, description) values (1, ''2026-12-03'', ''kosong'')', 'tidak seimbang');
select expect_error(\$q\$ with e as (insert into journal_entries (branch_id, entry_date, description) values (1, '2026-12-03', 'x') returning id) select post_journal(1, 1, '2026-12-03', 'x', null, null, array[1, 2], array[100, -90]) \$q\$, 'tidak seimbang');
select expect_error('insert into journal_lines (entry_id, account_id, debit) values (1, 1, 5)', 'transaksi yang sama');
begin; -- jurnal manual yang benar
insert into journal_entries (branch_id, entry_date, description) values (1, '2026-12-03', 'manual');
insert into journal_lines (entry_id, account_id, debit, credit)
  select max(id), a, d, c from journal_entries, (values (1, 50, 0), (4, 0, 50)) v (a, d, c) group by a, d, c;
commit;
begin; -- dibalik lagi supaya persediaan di jurnal = nilai stok
insert into journal_entries (branch_id, entry_date, description) values (1, '2026-12-03', 'balik');
insert into journal_lines (entry_id, account_id, debit, credit)
  select max(id), a, d, c from journal_entries, (values (4, 50, 0), (1, 0, 50)) v (a, d, c) group by a, d, c;
commit;

-- Saldo awal dengan harga berbeda: rata-rata (720000 + 280000) / 100 = 10000
insert into stock_adjustments (branch_id, doc_date, warehouse_id, account_id, reason) values (1, '2026-12-05', 1, 4, 'Saldo awal');
insert into stock_adjustment_lines (doc_id, product_id, qty, value) values (1, 1, 28, 280000), (1, 2, 3, 100);
update stock_adjustments set status = 'posted';
select expect_eq('rata-rata', (select value / qty from stock_balances where product_id = 1)::int, 10000);

-- Transfer lalu dibatalkan; pembulatan 100 / 3 tidak boleh menghilangkan nilai
insert into stock_transfers (branch_id, doc_date, warehouse_id, to_warehouse_id) values (1, '2026-12-06', 1, 2);
insert into stock_transfer_lines (doc_id, product_id, qty) values (1, 2, 1), (1, 1, 40);
update stock_transfers set status = 'posted';
select expect_eq('stok G2', (select string_agg((product_id, qty, value)::text, ' ' order by product_id) from stock_balances where warehouse_id = 2),
  '(1,40.0000,400000.00) (2,1.0000,33.33)');
select expect_error('update stock_transfers set status = ''void''', 'check constraint');
update stock_transfers set status = 'void', void_date = '2026-12-07', void_reason = 'Salah gudang';
select expect_eq('G2 kosong', (select sum(qty) + sum(value) from stock_balances where warehouse_id = 2), 0::numeric);
select expect_eq('nilai G1 utuh', (select sum(value) from stock_balances where warehouse_id = 1), 1000100::numeric);

-- Penerimaan dibatalkan setelah harga rata-rata berubah: selisihnya masuk akun 3
insert into stock_adjustments (branch_id, doc_date, warehouse_id, account_id, reason) values (1, '2026-12-08', 1, 4, 'Naik harga');
insert into stock_adjustment_lines (doc_id, product_id, qty, value) values (2, 1, 100, 2000000);
update stock_adjustments set status = 'posted' where id = 2;
update goods_receipts set status = 'void', void_date = '2026-12-09', void_reason = 'Salah kirim';
select expect_eq('sisa 128 pcs', (select (qty, value)::text from stock_balances where warehouse_id = 1 and product_id = 1), '(128.0000,1920000.00)');
select expect_eq('utang belum ditagih kembali nol', (select sum(debit - credit) from journal_lines where account_id = 2), 0::numeric);
select expect_eq('selisih', (select sum(debit - credit) from journal_lines where account_id = 3), 360000::numeric);
update purchase_orders set status = 'void', void_date = '2026-12-09', void_reason = 'Batal';

-- Tutup buku
update companies set books_closed_until = '2026-12-31';
select expect_error('update stock_adjustments set status = ''void'', void_date = ''2026-12-31'', void_reason = ''x'' where id = 2', 'sudah ditutup');
update companies set books_closed_until = null;

-- Isolasi antar perusahaan
select expect_eq('hanya perusahaan sendiri', (select string_agg(code, ',') from companies), 'A');
select expect_error('insert into partners (company_id, code, name, is_vendor) values (2, ''X'', ''X'', true)', 'row-level security');
select expect_error('insert into warehouses (branch_id, code, name) values (2, ''X'', ''X'')', 'foreign key');
select set_config('app.company_id', '2', false), set_config('app.user_id', '2', false) \g /dev/null
select expect_eq('PT B tidak melihat data PT A', (select count(*) from products) + (select count(*) from stock_balances)
  + (select count(*) from journal_entries) + (select count(*) from audit_logs where table_name = 'products'), 0::bigint);
select set_config('app.company_id', '', false) \g /dev/null
select expect_eq('sebelum pilih perusahaan', (select string_agg(code, ',') from companies), 'B');
select expect_eq('tanpa konteks tidak ada data', (select count(*) from branches), 0::bigint);
reset role;

select expect_error('update journal_lines set debit = 1', 'hanya bisa ditambah');
select expect_error('truncate stock_movements', 'hanya bisa ditambah');
select expect_eq('password tidak masuk audit', (select count(*) from audit_logs where new_data ? 'password'), 0::bigint);
select expect_eq('audit mencatat pelaku', (select user_id from audit_logs where table_name = 'purchase_orders' and new_data->>'status' = 'approved'), 1::bigint);
SQL

# 20 orang mengambil 1 pcs bersamaan dari stok 8: tepat 8 yang berhasil.
sql <<SQL
$as_app
insert into products (sku, name) values ('REBUTAN', 'Stok rebutan');
insert into stock_adjustments (branch_id, doc_date, warehouse_id, account_id, reason) values (1, '2026-12-10', 1, 4, 'awal');
insert into stock_adjustment_lines (doc_id, product_id, qty, value) values (3, 3, 8, 100);
update stock_adjustments set status = 'posted' where id = 3;
insert into stock_adjustments (branch_id, doc_date, warehouse_id, account_id, reason)
  select 1, '2026-12-10', 1, 4, 'ambil' from generate_series(1, 20);
insert into stock_adjustment_lines (doc_id, product_id, qty) select id, 3, -1 from stock_adjustments where reason = 'ambil';
SQL
out=$(mktemp)
for id in $(seq 4 23); do
  sql -c "$(echo "$as_app" | sed 's/ \\g.*//'); update stock_adjustments set status = 'posted' where id = $id" >/dev/null 2>>"$out" &
done
wait
[ "$(grep -c 'tidak cukup' "$out")" = 12 ] || { cat "$out"; exit 1; }

# Transfer bolak-balik antar dua gudang bersamaan tidak boleh deadlock.
sql <<SQL
$as_app
insert into stock_adjustments (branch_id, doc_date, warehouse_id, account_id, reason) values (1, '2026-12-10', 2, 4, 'awal G2');
insert into stock_adjustment_lines (doc_id, product_id, qty, value) values (24, 1, 100, 1000000), (24, 2, 100, 5000);
insert into stock_adjustments (branch_id, doc_date, warehouse_id, account_id, reason) values (1, '2026-12-10', 1, 4, 'tambah G1');
insert into stock_adjustment_lines (doc_id, product_id, qty, value) values (25, 2, 100, 5000);
update stock_adjustments set status = 'posted' where id in (24, 25);
insert into stock_transfers (branch_id, doc_date, warehouse_id, to_warehouse_id)
  select 1, '2026-12-11', 1 + n % 2, 2 - n % 2 from generate_series(1, 40) n;
insert into stock_transfer_lines (doc_id, product_id, qty)
  select t.id, 1 + (t.id / 2 + p) % 2, 1 from stock_transfers t, generate_series(0, 1) p where t.id > 1;
SQL
: >"$out"
for id in $(seq 2 41); do
  sql -c "$(echo "$as_app" | sed 's/ \\g.*//'); update stock_transfers set status = 'posted' where id = $id" >/dev/null 2>>"$out" &
done
wait
[ ! -s "$out" ] || { cat "$out"; exit 1; }

# Dokumen umum memakai prefix sendiri dan mengikuti aturan status yang sama.
sql <<SQL
$as_app
insert into records (branch_id, type, prefix, doc_date, party) values (1, 'tiket', 'TK', '2026-12-12', 'Toko A'), (1, 'bbm', 'BM', '2026-12-12', 'BK 1');
select expect_error('update records set status = ''submitted'' where id = 1', 'belum punya baris');
insert into record_lines (doc_id, data) values (1, '{}'), (2, '{}');
update records set status = 'submitted';
select expect_eq('nomor per jenis', (select string_agg(number, ' ' order by id) from records), 'TK/MDN/2026/12/00001 BM/MDN/2026/12/00001');
select expect_error('update records set status = ''posted'' where id = 1', 'tidak bisa berubah');
update records set status = 'approved' where id = 1;
update records set status = 'posted' where id = 1;
select expect_error('update records set party = ''x'' where id = 1', 'tidak bisa diedit');
select expect_error('delete from record_lines where doc_id = 1', 'masih draft');
select set_config('app.company_id', '2', false) \\g /dev/null
select expect_eq('dokumen umum terpisah per perusahaan', (select count(*) from records), 0::bigint);
SQL

# Enam penerimaan penuh untuk satu PO, dibuat dan diposting sekaligus: tepat satu yang berhasil, tanpa deadlock.
sql <<SQL
$as_app
insert into purchase_orders (branch_id, doc_date, vendor_id) select 1, '2026-12-12', id from partners where code = 'V1';
insert into purchase_order_lines (doc_id, product_id, unit_id, qty, unit_price) select max(id), 1, 1, 10, 1000 from purchase_orders;
update purchase_orders set status = 'submitted' where id = (select max(id) from purchase_orders);
update purchase_orders set status = 'approved' where id = (select max(id) from purchase_orders);
SQL
for _ in $(seq 6); do
  sql >/dev/null 2>>"$out" <<SQL &
begin;
$as_app
insert into goods_receipts (branch_id, doc_date, po_id, warehouse_id) select 1, '2026-12-13', max(id), 1 from purchase_orders returning id \\gset
insert into goods_receipt_lines (doc_id, po_line_id, qty) select :id, max(id), 10 from purchase_order_lines;
select pg_sleep(0.5);
update goods_receipts set status = 'posted' where id = :id;
commit;
SQL
done
wait
[ "$(grep -c 'melebihi jumlah di PO' "$out")" = 5 ] && ! grep -q deadlock "$out" || { cat "$out"; exit 1; }

# Pemeriksaan akhir: ringkasan stok = mutasi, dan nilai stok = akun persediaan di jurnal.
sql <<'SQL'
select expect_eq('stok rebutan habis', (select (qty, value)::text from stock_balances where product_id = 3), '(0.0000,0.00)');
select expect_eq('saldo = mutasi', (select count(*) from stock_balances b
  where (qty, value)::text is distinct from (select (sum(m.qty), sum(m.value))::text from stock_movements m
    where m.warehouse_id = b.warehouse_id and m.product_id = b.product_id)), 0::bigint);
select expect_eq('nilai stok = akun persediaan', (select sum(value) from stock_balances),
  (select sum(debit - credit) from journal_lines where account_id = 1));
select expect_eq('nomor urut tanpa bolong', (select count(*) from journal_entries), (select last_number from document_sequences where doc_type = 'JV'));
SQL
echo "Semua uji lulus."
