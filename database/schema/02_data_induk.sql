-- Data induk: satuan, produk, gudang, mitra, dan akun.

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
  data jsonb not null default '{}', -- isian lain dari config/modules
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
  is_active boolean not null default true,
  data jsonb not null default '{}',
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
  is_active boolean not null default true,
  data jsonb not null default '{}',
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
  is_active boolean not null default true,
  data jsonb not null default '{}',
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
