-- Batch barang yang punya tanggal kedaluwarsa, mutasi rekening dari bank, dan kehadiran karyawan.

create table batches (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  warehouse_id bigint not null,
  product_id bigint not null,
  code text not null,
  expires_on date not null,
  qty numeric(18,4) not null check (qty > 0), -- jumlah saat diterima
  unique (company_id, warehouse_id, product_id, code),
  foreign key (company_id, warehouse_id) references warehouses (company_id, id),
  foreign key (company_id, product_id) references products (company_id, id)
);
create index on batches (warehouse_id, expires_on);

-- Sisa tiap batch dihitung dari stok gudang, dengan anggapan yang paling dekat kedaluwarsa keluar lebih dulu.
-- shortcut: transfer tidak ikut memindahkan batch, catat batch di stock_movements bila pelacakan per batch diwajibkan
create view batch_stock with (security_invoker = true) as
select b.*, greatest(0, least(b.qty, coalesce(s.qty, 0) - coalesce(sum(b.qty) over (
  partition by b.warehouse_id, b.product_id order by b.expires_on desc, b.id desc rows between unbounded preceding and 1 preceding), 0))) as rest
from batches b left join stock_balances s on s.warehouse_id = b.warehouse_id and s.product_id = b.product_id;

-- Penerimaan membuat batch baru. Batch hasil produksi memakai nomor lot dan tanggal di dokumennya.
-- shortcut: umur simpan barang dari pemasok dianggap 12 bulan, tambah isian tanggal di penerimaan bila pemasok mencantumkannya
create function create_batches() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
begin
  if tg_table_name = 'goods_receipts' then
    insert into batches (company_id, warehouse_id, product_id, code, expires_on, qty)
    select m.company_id, m.warehouse_id, m.product_id, split_part(p.sku, '-', 1) || '-' || to_char(new.doc_date, 'YYMM'), (new.doc_date + interval '12 months')::date, m.qty
    from stock_movements m join products p on p.id = m.product_id
    join entries e on e.company_id = p.company_id and e.type = 'kategori' and e.name = p.data->>'kategori' and e.data->>'lacak_kedaluwarsa' = 'Ya'
    where m.source_type = 'goods_receipts' and m.source_id = new.id and m.qty > 0
    on conflict (company_id, warehouse_id, product_id, code) do update set qty = batches.qty + excluded.qty;
  elsif new.data->>'kedaluwarsa' is not null then
    insert into batches (company_id, warehouse_id, product_id, code, expires_on, qty)
    select company_id, warehouse_id, product_id, coalesce(new.data->>'lot', new.number), (new.data->>'kedaluwarsa')::date, qty
    from stock_movements where source_type = 'records' and source_id = new.id and qty > 0
    on conflict (company_id, warehouse_id, product_id, code) do update set qty = batches.qty + excluded.qty;
  end if;
  return null;
end $$;
-- Nama diawali z supaya berjalan setelah trigger post yang mencatat mutasi stok.
create trigger z_batches after update of status on goods_receipts for each row when (new.status = 'posted' and old.status <> 'posted') execute function create_batches();
create trigger z_batches after update of status on records for each row when (new.type = 'hasil-produksi' and new.status = 'posted' and old.status <> 'posted') execute function create_batches();

create table bank_mutations (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  bank_id bigint not null,         -- data induk rekening
  tx_date date not null,
  description text not null,
  amount numeric(18,2) not null check (amount <> 0), -- positif berarti uang masuk
  record_id bigint,                -- uang masuk, pembayaran, atau jurnal umum pasangannya
  auto boolean not null default false,
  created_at timestamptz not null default now(),
  foreign key (company_id, bank_id) references entries (company_id, id),
  foreign key (company_id, record_id) references records (company_id, id),
  unique (record_id, bank_id)
);
create index on bank_mutations (bank_id, tx_date);

-- Satu baris untuk satu karyawan di satu hari: jadwal shift sekaligus absennya.
create table attendances (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  employee_id bigint not null,     -- data induk karyawan
  work_date date not null,
  shift text not null check (shift in ('Kantor', 'Pagi', 'Sore', 'Malam', 'Sopir', 'Libur')),
  published boolean not null default true,
  check_in time,
  check_out time,
  place text,
  correction jsonb,                -- koreksi yang diajukan karyawan: masuk, pulang, alasan
  unique (employee_id, work_date),
  foreign key (company_id, branch_id) references branches (company_id, id),
  foreign key (company_id, employee_id) references entries (company_id, id),
  check (check_out is null or check_in is not null)
);
create index on attendances (branch_id, work_date);

select setup_tenant_table(t) from unnest(array['batches', 'bank_mutations', 'attendances']) t;
grant select on batch_stock to erpify_app;
