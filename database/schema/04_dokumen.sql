-- Tabel dokumen pembelian dan gudang.

-- Kolom umum semua dokumen: number, doc_date, status, void_date, void_reason. Baris selalu memakai doc_id.
-- Isian keterangan yang tidak ikut dihitung disimpan di data.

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
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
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
  status doc_status not null default 'draft',
  void_date date,
  void_reason text,
  warehouse_id bigint not null,
  account_id bigint not null, -- akun lawan, misalnya ekuitas saldo awal atau beban selisih stok
  reason text not null,
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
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
  status doc_status not null default 'draft',
  void_date date,
  void_reason text,
  warehouse_id bigint not null, -- gudang asal
  to_warehouse_id bigint not null check (to_warehouse_id <> warehouse_id),
  note text,
  data jsonb not null default '{}',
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
  data jsonb not null default '{}',
  foreign key (company_id, doc_id) references stock_transfers (company_id, id) on delete cascade,
  foreign key (company_id, product_id) references products (company_id, id)
);
create index on stock_transfer_lines (doc_id);
