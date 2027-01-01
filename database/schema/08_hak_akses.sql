-- Memasang aturan, Row Level Security, dan hak akses ke tiap tabel.

do $$ begin
  if not exists (select from pg_roles where rolname = 'erpify_app') then
    create role erpify_app nologin;
  end if;
end $$;

-- Panggil untuk setiap tabel baru yang punya company_id.
create function setup_tenant_table(t text) returns void language plpgsql as $$
begin
  execute format('alter table %I enable row level security', t);
  execute format('create policy tenant on %I using (company_id = (select app_company_id()))', t);
  execute format('create trigger audit after insert or update or delete on %I for each row execute function write_audit()', t);
  execute format('grant select, insert, update, delete on %I to erpify_app', t);
end $$;

-- Panggil untuk setiap dokumen baru, setelah setup_tenant_table untuk kedua tabelnya.
create function setup_document(t text, t_lines text, prefix text) returns void language plpgsql as $$
begin
  execute format('create trigger guard before insert or update or delete on %I for each row execute function guard_document(%L, %L)', t, prefix, t_lines);
  execute format('create trigger guard before insert or update or delete on %I for each row execute function guard_lines(%L)', t_lines, t);
  execute format('create index on %I (company_id, doc_date)', t);
  insert into permissions select t || '.' || a from unnest('{view,create,approve,void}'::text[]) a;
end $$;

select setup_tenant_table(t) from unnest(array[
  'branches', 'roles', 'role_permissions', 'user_roles', 'units', 'products', 'product_units', 'warehouses',
  'partners', 'accounts', 'posting_accounts',
  'purchase_requisitions', 'purchase_requisition_lines', 'purchase_orders', 'purchase_order_lines',
  'goods_receipts', 'goods_receipt_lines', 'stock_adjustments', 'stock_adjustment_lines',
  'stock_transfers', 'stock_transfer_lines'
]) t;
revoke update on product_units from erpify_app;

select setup_document('purchase_requisitions', 'purchase_requisition_lines', 'PR');
select setup_document('purchase_orders', 'purchase_order_lines', 'PO');
select setup_document('goods_receipts', 'goods_receipt_lines', 'GRN');
select setup_document('stock_adjustments', 'stock_adjustment_lines', 'ADJ');
select setup_document('stock_transfers', 'stock_transfer_lines', 'TRF');

insert into permissions values
  ('settings.manage'), ('users.manage'), ('master_data.view'), ('master_data.manage'),
  ('journals.view'), ('journals.create'), ('books.close'), ('stock.view'), ('audit_logs.view');

do $$ declare t text; begin
  foreach t in array array['audit_logs', 'journal_entries', 'journal_lines', 'stock_movements', 'stock_balances', 'document_sequences'] loop
    execute format('alter table %I enable row level security', t);
    execute format('create policy tenant on %I using (company_id = (select app_company_id()))', t);
    execute format('grant select on %I to erpify_app', t);
  end loop;
  foreach t in array array['audit_logs', 'journal_entries', 'journal_lines', 'stock_movements'] loop
    execute format('create trigger append_only before update or delete or truncate on %I for each statement execute function forbid_change()', t);
  end loop;
end $$;
grant insert on journal_entries, journal_lines to erpify_app; -- untuk jurnal umum manual

-- Company baru dibuat oleh pemilik database, bukan oleh aplikasi.
alter table companies enable row level security;
create policy tenant on companies using (id = (select app_company_id()));
create trigger audit after insert or update or delete on companies for each row execute function write_audit();
create trigger audit after insert or update or delete on users for each row execute function write_audit();
grant select, update on companies to erpify_app;
grant select, insert, update on users to erpify_app;
grant select, insert, update, delete on password_reset_tokens to erpify_app;
grant select on permissions to erpify_app;

-- Supaya user bisa memilih perusahaan setelah login, sebelum app.company_id diisi.
create policy own_membership on user_roles for select using (user_id = (select app_user_id()));
create policy own_membership on companies for select
  using (id in (select company_id from user_roles where user_id = (select app_user_id())));
