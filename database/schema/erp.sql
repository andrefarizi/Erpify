-- Fondasi ERP: core, master data, stok, pembelian, jurnal. Butuh PostgreSQL 15+.
--
-- Cara pakai dari aplikasi:
--   * Koneksi aplikasi memakai user yang menjadi anggota role erp_app, bukan pemilik tabel,
--     supaya Row Level Security berlaku.
--   * Awali setiap transaksi dengan baris ini, setelah memastikan user memang anggota company itu:
--       select set_config('app.company_id', '1', true), set_config('app.user_id', '7', true);
--   * Submit/approve/posting/void cukup dengan UPDATE kolom status. Nomor dokumen, stok, dan jurnal
--     dibuat oleh trigger di transaksi yang sama.

begin;

create function app_company_id() returns bigint language sql stable
as $$ select nullif(current_setting('app.company_id', true), '')::bigint $$;

create function app_user_id() returns bigint language sql stable
as $$ select nullif(current_setting('app.user_id', true), '')::bigint $$;

create type doc_status as enum ('draft', 'submitted', 'approved', 'rejected', 'posted', 'void');
create type account_type as enum ('asset', 'liability', 'equity', 'revenue', 'expense');

------------------------------------------------------------------ Core & IAM

create table companies (
  id bigint generated always as identity primary key,
  code text not null unique,
  name text not null,
  npwp text,
  books_closed_until date, -- tutup buku: transaksi bertanggal <= ini ditolak
  created_at timestamptz not null default now()
);

create table branches (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  code text not null,
  name text not null,
  unique (company_id, code),
  unique (company_id, id)
);

-- Tanpa company_id karena satu user bisa masuk ke banyak perusahaan.
-- Daftar user per perusahaan harus selalu di-join lewat user_roles.
create table users (
  id bigint generated always as identity primary key,
  email text not null,
  name text not null,
  password text not null,
  remember_token text,
  is_active boolean not null default true,
  created_at timestamptz not null default now()
);
create unique index on users (lower(email));

create table permissions (code text primary key);

create table roles (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  name text not null,
  unique (company_id, name),
  unique (company_id, id)
);

create table role_permissions (
  company_id bigint not null default app_company_id(),
  role_id bigint not null,
  permission_code text not null references permissions,
  primary key (role_id, permission_code),
  foreign key (company_id, role_id) references roles (company_id, id) on delete cascade
);

create table user_roles (
  company_id bigint not null default app_company_id(),
  user_id bigint not null references users,
  role_id bigint not null,
  branch_id bigint, -- null = semua cabang
  unique nulls not distinct (user_id, role_id, branch_id),
  foreign key (company_id, role_id) references roles (company_id, id) on delete cascade,
  foreign key (company_id, branch_id) references branches (company_id, id)
);

create table audit_logs (
  id bigint generated always as identity primary key,
  company_id bigint,
  user_id bigint,
  table_name text not null,
  row_id bigint,
  action text not null,
  old_data jsonb,
  new_data jsonb,
  created_at timestamptz not null default now()
);
create index on audit_logs (company_id, table_name, row_id);

create table document_sequences (
  company_id bigint not null references companies,
  branch_id bigint not null references branches,
  doc_type text not null,
  period text not null,
  last_number bigint not null,
  primary key (branch_id, doc_type, period)
);

---------------------------------------------------------------- Master data

create table units (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  code text not null,
  name text not null,
  unique (company_id, code),
  unique (company_id, id)
);

create table products (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  sku text not null,
  name text not null,
  min_stock numeric(18,4) not null default 0 check (min_stock >= 0), -- satuan dasar
  is_active boolean not null default true,
  unique (company_id, sku),
  unique (company_id, id)
);

-- 1 unit = factor satuan dasar. Satuan dasar adalah baris dengan factor 1; stok selalu dicatat di situ.
-- Faktor tidak bisa diubah (lihat grant di bawah) karena akan mengubah arti PO lama.
create table product_units (
  company_id bigint not null default app_company_id(),
  product_id bigint not null,
  unit_id bigint not null,
  factor numeric(18,6) not null check (factor > 0),
  primary key (product_id, unit_id),
  foreign key (company_id, product_id) references products (company_id, id),
  foreign key (company_id, unit_id) references units (company_id, id)
);
create unique index on product_units (product_id) where factor = 1;

create table warehouses (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  code text not null,
  name text not null,
  unique (company_id, code),
  unique (company_id, id),
  unique (company_id, branch_id, id),
  foreign key (company_id, branch_id) references branches (company_id, id)
);

create table partners (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  code text not null,
  name text not null,
  npwp text,
  is_vendor boolean not null default false,
  is_customer boolean not null default false,
  check (is_vendor or is_customer),
  unique (company_id, code),
  unique (company_id, id)
);

create table accounts (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  code text not null,
  name text not null,
  type account_type not null,
  unique (company_id, code),
  unique (company_id, id)
);

-- Akun yang dipakai jurnal otomatis.
create table posting_accounts (
  company_id bigint not null default app_company_id(),
  purpose text not null check (purpose in (
    'inventory',          -- persediaan
    'grni',               -- barang diterima, belum ditagih vendor
    'inventory_variance'  -- selisih nilai saat penerimaan dibatalkan
  )),
  account_id bigint not null,
  primary key (company_id, purpose),
  foreign key (company_id, account_id) references accounts (company_id, id)
);

--------------------------------------------------- Buku besar (append-only)

create table journal_entries (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  number text not null,
  entry_date date not null,
  description text not null,
  source_type text, -- nama tabel dokumen asal; null = jurnal manual
  source_id bigint,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, branch_id) references branches (company_id, id)
);
create index on journal_entries (company_id, entry_date);
create index on journal_entries (source_type, source_id);

create table journal_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  entry_id bigint not null,
  account_id bigint not null,
  debit numeric(18,2) not null default 0,
  credit numeric(18,2) not null default 0,
  check (debit >= 0 and credit >= 0 and (debit = 0) <> (credit = 0)),
  foreign key (company_id, entry_id) references journal_entries (company_id, id),
  foreign key (company_id, account_id) references accounts (company_id, id)
);
create index on journal_lines (entry_id);
create index on journal_lines (account_id);

-- qty dalam satuan dasar, + masuk / - keluar. value untuk barang keluar diisi trigger (moving average).
create table stock_movements (
  id bigint generated always as identity primary key,
  company_id bigint not null references companies,
  warehouse_id bigint not null references warehouses,
  product_id bigint not null references products,
  qty numeric(18,4) not null,
  value numeric(18,2) not null,
  moved_on date not null,
  source_type text not null,
  source_id bigint not null,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((qty > 0 and value >= 0) or (qty < 0 and value <= 0))
);
create index on stock_movements (product_id, warehouse_id, id);
create index on stock_movements (source_type, source_id);

-- Ringkasan dari stock_movements; baris inilah yang dikunci saat dua orang memakai stok yang sama.
create table stock_balances (
  company_id bigint not null references companies,
  warehouse_id bigint not null references warehouses,
  product_id bigint not null references products,
  qty numeric(18,4) not null default 0 check (qty >= 0),
  value numeric(18,2) not null default 0 check (value >= 0),
  primary key (warehouse_id, product_id)
);

------------------------------------------------------------------- Dokumen
-- Kolom umum semua dokumen: number, doc_date, status, void_date, void_reason. Baris selalu memakai doc_id.

create table purchase_requisitions (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  number text,
  doc_date date not null,
  status doc_status not null default 'draft' check (status <> 'posted'),
  void_date date,
  void_reason text,
  note text,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((status = 'void') = (void_date is not null) and (status = 'void') = (void_reason is not null)),
  check (void_date >= doc_date),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, branch_id) references branches (company_id, id)
);

create table purchase_requisition_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  doc_id bigint not null,
  product_id bigint not null,
  unit_id bigint not null,
  qty numeric(18,4) not null check (qty > 0),
  unique (company_id, id),
  foreign key (company_id, doc_id) references purchase_requisitions (company_id, id) on delete cascade,
  foreign key (company_id, product_id) references products (company_id, id),
  foreign key (product_id, unit_id) references product_units
);
create index on purchase_requisition_lines (doc_id);

create table purchase_orders (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  number text,
  doc_date date not null,
  status doc_status not null default 'draft' check (status <> 'posted'),
  void_date date,
  void_reason text,
  vendor_id bigint not null,
  note text,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((status = 'void') = (void_date is not null) and (status = 'void') = (void_reason is not null)),
  check (void_date >= doc_date),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, branch_id) references branches (company_id, id),
  foreign key (company_id, vendor_id) references partners (company_id, id)
);

create table purchase_order_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  doc_id bigint not null,
  requisition_line_id bigint,
  product_id bigint not null,
  unit_id bigint not null,
  qty numeric(18,4) not null check (qty > 0),
  unit_price numeric(18,2) not null check (unit_price >= 0), -- per unit_id, belum termasuk PPN
  unique (company_id, id),
  foreign key (company_id, doc_id) references purchase_orders (company_id, id) on delete cascade,
  foreign key (company_id, requisition_line_id) references purchase_requisition_lines (company_id, id),
  foreign key (company_id, product_id) references products (company_id, id),
  foreign key (product_id, unit_id) references product_units
);
create index on purchase_order_lines (doc_id);
create index on purchase_order_lines (requisition_line_id);

create table goods_receipts (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  number text,
  doc_date date not null,
  status doc_status not null default 'draft' check (status in ('draft', 'posted', 'void')),
  void_date date,
  void_reason text,
  po_id bigint not null,
  warehouse_id bigint not null,
  note text,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((status = 'void') = (void_date is not null) and (status = 'void') = (void_reason is not null)),
  check (void_date >= doc_date),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, po_id) references purchase_orders (company_id, id),
  foreign key (company_id, branch_id, warehouse_id) references warehouses (company_id, branch_id, id)
);
create index on goods_receipts (po_id);

create table goods_receipt_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  doc_id bigint not null,
  po_line_id bigint not null,
  qty numeric(18,4) not null check (qty > 0), -- dalam satuan baris PO
  foreign key (company_id, doc_id) references goods_receipts (company_id, id) on delete cascade,
  foreign key (company_id, po_line_id) references purchase_order_lines (company_id, id)
);
create index on goods_receipt_lines (doc_id);
create index on goods_receipt_lines (po_line_id);

-- Untuk saldo awal, hasil stock opname, barang rusak, dan pemakaian internal.
create table stock_adjustments (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  number text,
  doc_date date not null,
  status doc_status not null default 'draft' check (status in ('draft', 'posted', 'void')),
  void_date date,
  void_reason text,
  warehouse_id bigint not null,
  account_id bigint not null, -- akun lawan, misalnya ekuitas saldo awal atau beban selisih stok
  reason text not null,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((status = 'void') = (void_date is not null) and (status = 'void') = (void_reason is not null)),
  check (void_date >= doc_date),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, account_id) references accounts (company_id, id),
  foreign key (company_id, branch_id, warehouse_id) references warehouses (company_id, branch_id, id)
);

create table stock_adjustment_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  doc_id bigint not null,
  product_id bigint not null,
  qty numeric(18,4) not null check (qty <> 0), -- satuan dasar, + tambah / - kurang
  value numeric(18,2) check (value >= 0),      -- total nilai, hanya untuk penambahan
  check ((qty > 0) = (value is not null)),
  foreign key (company_id, doc_id) references stock_adjustments (company_id, id) on delete cascade,
  foreign key (company_id, product_id) references products (company_id, id)
);
create index on stock_adjustment_lines (doc_id);

create table stock_transfers (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  number text,
  doc_date date not null,
  status doc_status not null default 'draft' check (status in ('draft', 'posted', 'void')),
  void_date date,
  void_reason text,
  warehouse_id bigint not null, -- gudang asal
  to_warehouse_id bigint not null check (to_warehouse_id <> warehouse_id),
  note text,
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((status = 'void') = (void_date is not null) and (status = 'void') = (void_reason is not null)),
  check (void_date >= doc_date),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, to_warehouse_id) references warehouses (company_id, id),
  foreign key (company_id, branch_id, warehouse_id) references warehouses (company_id, branch_id, id)
);

create table stock_transfer_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  doc_id bigint not null,
  product_id bigint not null,
  qty numeric(18,4) not null check (qty > 0), -- satuan dasar
  foreign key (company_id, doc_id) references stock_transfers (company_id, id) on delete cascade,
  foreign key (company_id, product_id) references products (company_id, id)
);
create index on stock_transfer_lines (doc_id);

------------------------------------------------------- Aturan umum dokumen

-- shortcut: format tetap TIPE/CABANG/TAHUN/BULAN/00001, buat tabel format bila ada perusahaan yang minta pola lain
create function next_number(p_branch bigint, p_type text, p_date date) returns text
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  b branches;
  n bigint;
  v_period text := to_char(p_date, 'YYYY/MM');
begin
  select * into strict b from branches where id = p_branch;
  insert into document_sequences as s (company_id, branch_id, doc_type, period, last_number)
  values (b.company_id, b.id, p_type, v_period, 1)
  on conflict (branch_id, doc_type, period) do update set last_number = s.last_number + 1
  returning s.last_number into n;
  return format('%s/%s/%s/%s', p_type, b.code, v_period, lpad(n::text, greatest(5, length(n::text)), '0'));
end $$;

-- Argumen trigger: prefix nomor, tabel baris.
create function guard_document() returns trigger language plpgsql as $$
declare
  has_lines boolean;
  ignored text[] := '{status,void_date,void_reason}';
begin
  if tg_op = 'INSERT' then
    if new.status <> 'draft' or new.number is not null then
      raise exception 'Dokumen baru harus berstatus draft dan belum bernomor';
    end if;
    return new;
  end if;

  if tg_op = 'DELETE' then
    if old.status <> 'draft' or old.number is not null then
      raise exception 'Dokumen % sudah bernomor, tidak bisa dihapus', old.number;
    end if;
    return old;
  end if;

  if new.number is distinct from old.number
     or (old.number is not null and (new.doc_date, new.branch_id) is distinct from (old.doc_date, old.branch_id)) then
    raise exception 'Nomor, tanggal, dan cabang dokumen % tidak bisa diubah', old.number;
  end if;

  if new.status = old.status then
    if old.status <> 'draft' and new is distinct from old then
      raise exception 'Dokumen % berstatus %, tidak bisa diedit', old.number, old.status;
    end if;
    return new;
  end if;

  if format('%s>%s', old.status, new.status) <> all (array[
    'draft>submitted', 'submitted>draft', 'submitted>approved', 'submitted>rejected', 'approved>void',
    'draft>posted', 'posted>void'
  ]) then
    raise exception 'Status dokumen tidak bisa berubah dari % ke %', old.status, new.status;
  end if;

  if old.status <> 'draft' then
    if to_jsonb(new) - ignored is distinct from to_jsonb(old) - ignored then
      raise exception 'Dokumen % berstatus %, tidak bisa diedit', old.number, old.status;
    end if;
    return new;
  end if;

  execute format('select exists (select from %I where doc_id = $1)', tg_argv[1]) into has_lines using new.id;
  if not has_lines then
    raise exception 'Dokumen belum punya baris barang';
  end if;
  -- Nomor baru dipakai saat keluar dari draft, jadi draft yang dihapus tidak membuat nomor bolong.
  new.number := coalesce(new.number, next_number(new.branch_id, tg_argv[0], new.doc_date));
  return new;
end $$;

-- Argumen trigger: tabel dokumen. FOR SHARE mencegah baris berubah tepat saat dokumennya diposting.
create function guard_lines() returns trigger language plpgsql as $$
declare
  is_locked boolean;
begin
  execute format(
    'select bool_or(status <> ''draft'') from (select status from %I where id in ($1, $2) for share) d', tg_argv[0]
  ) into is_locked using old.doc_id, new.doc_id;
  if is_locked then
    raise exception 'Baris dokumen hanya bisa diubah saat dokumen masih draft';
  end if;
  return coalesce(new, old);
end $$;

create function write_audit() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  o jsonb := to_jsonb(old) - '{password,remember_token}'::text[];
  n jsonb := to_jsonb(new) - '{password,remember_token}'::text[];
  r jsonb := coalesce(n, o);
begin
  insert into audit_logs (company_id, user_id, table_name, row_id, action, old_data, new_data)
  values (
    coalesce((r->>'company_id')::bigint, case when tg_table_name = 'companies' then (r->>'id')::bigint end, app_company_id()),
    app_user_id(), tg_table_name, (r->>'id')::bigint, tg_op, o, n
  );
  return null;
end $$;

create function forbid_change() returns trigger language plpgsql as $$
begin
  raise exception 'Tabel % hanya bisa ditambah. Koreksi lewat void atau jurnal balik', tg_table_name;
end $$;

----------------------------------------------------------- Aturan buku besar

-- FOR SHARE membuat proses tutup buku menunggu posting yang sedang berjalan.
create function assert_period_open(p_company bigint, p_date date) returns void language plpgsql as $$
declare
  closed_until date;
begin
  select books_closed_until into closed_until from companies where id = p_company for share;
  if p_date <= closed_until then
    raise exception 'Periode sampai % sudah ditutup', closed_until;
  end if;
end $$;

create function before_journal_entry() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
begin
  perform assert_period_open(new.company_id, new.entry_date);
  new.number := next_number(new.branch_id, 'JV', new.entry_date);
  new.created_at := now(); -- dipakai before_journal_line, jadi tidak boleh diisi aplikasi
  return new;
end $$;
create trigger before_insert before insert on journal_entries
  for each row execute function before_journal_entry();

-- now() tetap sama selama satu transaksi, jadi baris tidak bisa disusulkan ke jurnal lama.
create function before_journal_line() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
begin
  if not exists (select from journal_entries where id = new.entry_id and created_at = now()) then
    raise exception 'Baris jurnal harus dibuat di transaksi yang sama dengan jurnalnya';
  end if;
  return new;
end $$;
create trigger before_insert before insert on journal_lines
  for each row execute function before_journal_line();

create function assert_journal_balanced() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  d numeric;
  c numeric;
begin
  select coalesce(sum(debit), 0), coalesce(sum(credit), 0) into d, c from journal_lines where entry_id = new.id;
  if d <> c or d = 0 then
    raise exception 'Jurnal % tidak seimbang: debit %, kredit %', new.number, d, c;
  end if;
  return null;
end $$;
create constraint trigger balanced after insert on journal_entries
  deferrable initially deferred for each row execute function assert_journal_balanced();

-- shortcut: rata-rata dihitung menurut urutan posting, buat proses hitung ulang bila transaksi mundur tanggal jadi rutin
create function apply_stock_movement() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  bal stock_balances;
begin
  perform assert_period_open(new.company_id, new.moved_on);
  insert into stock_balances (company_id, warehouse_id, product_id)
  values (new.company_id, new.warehouse_id, new.product_id) on conflict do nothing;
  select * into bal from stock_balances
  where warehouse_id = new.warehouse_id and product_id = new.product_id for update;

  if new.qty < 0 then
    if bal.qty + new.qty < 0 then
      raise exception 'Stok % tidak cukup: tersedia %, diminta %',
        (select sku from products where id = new.product_id), trim_scale(bal.qty), trim_scale(-new.qty);
    end if;
    -- Saat stok habis, seluruh sisa nilai ikut keluar supaya tidak tertinggal selisih pembulatan.
    new.value := case when bal.qty + new.qty = 0 then -bal.value else round(bal.value * new.qty / bal.qty, 2) end;
  end if;

  update stock_balances set qty = qty + new.qty, value = value + new.value
  where warehouse_id = new.warehouse_id and product_id = new.product_id;
  return new;
end $$;
create trigger before_insert before insert on stock_movements
  for each row execute function apply_stock_movement();

------------------------------------------------------------ Posting otomatis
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
  for each row when (old.status <> new.status) execute function post_goods_receipt();
create trigger post after update of status on stock_adjustments
  for each row when (old.status <> new.status) execute function post_stock_adjustment();
create trigger post after update of status on stock_transfers
  for each row when (old.status <> new.status) execute function post_stock_transfer();
create trigger check_void after update of status on purchase_orders
  for each row when (new.status = 'void') execute function check_purchase_order_void();

---------------------------------------------- Pemasangan aturan & hak akses

do $$ begin
  if not exists (select from pg_roles where rolname = 'erp_app') then
    create role erp_app nologin;
  end if;
end $$;

-- Panggil untuk setiap tabel baru yang punya company_id.
create function setup_tenant_table(t text) returns void language plpgsql as $$
begin
  execute format('alter table %I enable row level security', t);
  execute format('create policy tenant on %I using (company_id = (select app_company_id()))', t);
  execute format('create trigger audit after insert or update or delete on %I for each row execute function write_audit()', t);
  execute format('grant select, insert, update, delete on %I to erp_app', t);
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
revoke update on product_units from erp_app;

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
    execute format('grant select on %I to erp_app', t);
  end loop;
  foreach t in array array['audit_logs', 'journal_entries', 'journal_lines', 'stock_movements'] loop
    execute format('create trigger append_only before update or delete or truncate on %I for each statement execute function forbid_change()', t);
  end loop;
end $$;
grant insert on journal_entries, journal_lines to erp_app; -- untuk jurnal umum manual

-- Company baru dibuat oleh pemilik database, bukan oleh aplikasi.
alter table companies enable row level security;
create policy tenant on companies using (id = (select app_company_id()));
create trigger audit after insert or update or delete on companies for each row execute function write_audit();
create trigger audit after insert or update or delete on users for each row execute function write_audit();
grant select, update on companies to erp_app;
grant select, insert, update on users to erp_app;
grant select on permissions to erp_app;

-- Supaya user bisa memilih perusahaan setelah login, sebelum app.company_id diisi.
create policy own_membership on user_roles for select using (user_id = (select app_user_id()));
create policy own_membership on companies for select
  using (id in (select company_id from user_roles where user_id = (select app_user_id())));

commit;
