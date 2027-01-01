-- Stok dan jurnal yang dibuat otomatis saat dokumen diposting.

-- Baris selalu diproses urut product_id supaya dua posting tidak saling mengunci (deadlock).

create function posting_account(p_company bigint, p_purpose text) returns bigint language plpgsql as $$
declare
  v_account bigint;
begin
  select account_id into v_account from posting_accounts where company_id = p_company and purpose = p_purpose;
  if v_account is null then
    raise exception 'Akun "%" belum diatur di posting_accounts', p_purpose;
  end if;
  return v_account;
end $$;

-- Nominal positif = debit, negatif = kredit.
create function post_journal(
  p_company bigint, p_branch bigint, p_date date, p_description text, p_source_type text, p_source_id bigint,
  p_accounts bigint[], p_amounts numeric[]
) returns void language plpgsql as $$
declare
  v_entry bigint;
begin
  if 0 = all (p_amounts) then
    return; -- misalnya barang bonus tanpa nilai
  end if;
  insert into journal_entries (company_id, branch_id, entry_date, description, source_type, source_id)
  values (p_company, p_branch, p_date, p_description, p_source_type, p_source_id) returning id into v_entry;
  insert into journal_lines (company_id, entry_id, account_id, debit, credit)
  select p_company, v_entry, account_id, greatest(amount, 0), greatest(-amount, 0)
  from unnest(p_accounts, p_amounts) as t (account_id, amount) where amount <> 0;
end $$;

-- Membalik semua mutasi sebuah dokumen dan mengembalikan perubahan nilai persediaannya.
create function reverse_stock(p_source_type text, p_source_id bigint, p_date date) returns numeric language sql as $$
  with m as (
    insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id)
    select company_id, warehouse_id, product_id, -qty, -value, p_date, source_type, source_id
    from stock_movements where source_type = p_source_type and source_id = p_source_id
    order by warehouse_id, product_id
    returning value
  )
  select sum(value) from m
$$;

create function post_goods_receipt() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_received numeric;
  v_returned numeric;
begin
  if new.status = 'posted' then
    -- Kunci PO supaya dua penerimaan bersamaan tidak melebihi pesanan.
    -- NO KEY: baris PO sudah dipegang foreign key, FOR UPDATE penuh akan membuat keduanya deadlock.
    perform from purchase_orders where id = new.po_id and status = 'approved' for no key update;
    if not found then
      raise exception 'PO belum disetujui atau sudah dibatalkan';
    end if;
    if exists (
      select from goods_receipt_lines l join purchase_order_lines p on p.id = l.po_line_id
      where l.doc_id = new.id and p.doc_id <> new.po_id
    ) then
      raise exception 'Ada baris penerimaan yang bukan milik PO ini';
    end if;
    if exists (
      select from purchase_order_lines p
      where p.doc_id = new.po_id and p.qty < (
        select sum(l.qty) from goods_receipt_lines l join goods_receipts g on g.id = l.doc_id
        where l.po_line_id = p.id and g.status = 'posted'
      )
    ) then
      raise exception 'Jumlah diterima melebihi jumlah di PO';
    end if;

    with m as (
      insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id)
      select new.company_id, new.warehouse_id, p.product_id, l.qty * u.factor, round(l.qty * p.unit_price, 2),
        new.doc_date, tg_table_name, new.id
      from goods_receipt_lines l
      join purchase_order_lines p on p.id = l.po_line_id
      join product_units u on u.product_id = p.product_id and u.unit_id = p.unit_id
      where l.doc_id = new.id order by p.product_id
      returning value
    )
    select sum(value) into v_received from m;
    perform post_journal(new.company_id, new.branch_id, new.doc_date, 'Penerimaan barang ' || new.number, tg_table_name, new.id,
      array[posting_account(new.company_id, 'inventory'), posting_account(new.company_id, 'grni')],
      array[v_received, -v_received]);
  else
    select sum(value) into v_received from stock_movements where source_type = tg_table_name and source_id = new.id;
    v_returned := -reverse_stock(tg_table_name, new.id, new.void_date);
    -- Barang keluar dengan harga rata-rata saat ini, yang bisa berbeda dari harga saat diterima.
    perform post_journal(new.company_id, new.branch_id, new.void_date, 'Batal penerimaan ' || new.number, tg_table_name, new.id,
      array[posting_account(new.company_id, 'grni'), posting_account(new.company_id, 'inventory'),
            posting_account(new.company_id, 'inventory_variance')],
      array[v_received, -v_returned, v_returned - v_received]);
  end if;
  return null;
end $$;

create function post_stock_adjustment() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_value numeric;
begin
  if new.status = 'posted' then
    with m as (
      insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id)
      select new.company_id, new.warehouse_id, product_id, qty, value, new.doc_date, tg_table_name, new.id
      from stock_adjustment_lines where doc_id = new.id order by product_id, id
      returning value
    )
    select sum(value) into v_value from m;
  else
    v_value := reverse_stock(tg_table_name, new.id, new.void_date);
  end if;
  perform post_journal(new.company_id, new.branch_id, coalesce(new.void_date, new.doc_date),
    case new.status when 'void' then 'Batal penyesuaian stok ' else 'Penyesuaian stok ' end || new.number, tg_table_name, new.id,
    array[posting_account(new.company_id, 'inventory'), new.account_id], array[v_value, -v_value]);
  return null;
end $$;

-- shortcut: transfer tidak membuat jurnal, tambahkan akun antar cabang bila neraca per cabang dibutuhkan
create function post_stock_transfer() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  l record;
  v_value numeric;
  v_from bigint := case new.status when 'posted' then new.warehouse_id else new.to_warehouse_id end;
  v_to bigint := case new.status when 'posted' then new.to_warehouse_id else new.warehouse_id end;
  v_date date := coalesce(new.void_date, new.doc_date);
begin
  -- Kunci kedua gudang dengan urutan tetap: transfer A ke B dan B ke A bisa terjadi bersamaan.
  perform from stock_balances
  where warehouse_id in (v_from, v_to)
    and product_id in (select product_id from stock_transfer_lines where doc_id = new.id)
  order by warehouse_id, product_id for update;

  for l in select product_id, qty from stock_transfer_lines where doc_id = new.id order by product_id loop
    insert into stock_movements (company_id, warehouse_id, product_id, qty, moved_on, source_type, source_id)
    values (new.company_id, v_from, l.product_id, -l.qty, v_date, tg_table_name, new.id) returning value into v_value;
    insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id)
    values (new.company_id, v_to, l.product_id, l.qty, -v_value, v_date, tg_table_name, new.id);
  end loop;
  return null;
end $$;

create function check_purchase_order_void() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
begin
  if exists (select from goods_receipts where po_id = new.id and status = 'posted') then
    raise exception 'PO % sudah punya penerimaan barang. Batalkan penerimaannya dulu', new.number;
  end if;
  return null;
end $$;

create trigger post after update of status on goods_receipts
  for each row when (old.status <> new.status and 'posted' in (old.status, new.status)) execute function post_goods_receipt();
create trigger post after update of status on stock_adjustments
  for each row when (old.status <> new.status and 'posted' in (old.status, new.status)) execute function post_stock_adjustment();
create trigger post after update of status on stock_transfers
  for each row when (old.status <> new.status and 'posted' in (old.status, new.status)) execute function post_stock_transfer();
create trigger check_void after update of status on purchase_orders
  for each row when (new.status = 'void') execute function check_purchase_order_void();
