-- Jurnal dan mutasi stok. Hanya bisa ditambah.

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
