-- Dokumen dan data induk umum untuk modul yang tidak mengubah stok atau jurnal.
-- Isian tiap jenis dijelaskan di config/modules, jadi modul baru tidak butuh tabel baru.
-- shortcut: belum memotong stok dan membuat jurnal, buat tabel sendiri seperti di 04 dan 07 saat sebuah jenis membutuhkannya

create table records (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  branch_id bigint not null,
  type text not null,
  prefix text not null check (prefix ~ '^[A-Z]{2,5}$'),
  number text,
  doc_date date not null,
  status doc_status not null default 'draft',
  stage text,                    -- keterangan status yang lebih rinci, misalnya Dibayar sebagian
  void_date date,
  void_reason text,
  party text not null,           -- isian utama, dipakai di daftar dan pencarian
  amount numeric(18,2),          -- jumlah semua baris, kosong bila jenisnya tidak bernilai uang
  data jsonb not null default '{}',
  source text,                   -- nomor dokumen sebelumnya, bisa dari tabel dokumen mana pun
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  check ((status = 'void') = (void_date is not null) and (status = 'void') = (void_reason is not null)),
  check (void_date >= doc_date),
  unique (company_id, number),
  unique (company_id, id),
  foreign key (company_id, branch_id) references branches (company_id, id)
);
create index on records (branch_id, type, id);
create index on records (source);

create table record_lines (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id(),
  doc_id bigint not null,
  data jsonb not null,
  foreign key (company_id, doc_id) references records (company_id, id) on delete cascade
);
create index on record_lines (doc_id);

create table entries (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  type text not null,
  code text not null,
  name text not null,
  data jsonb not null default '{}',
  is_active boolean not null default true,
  created_at timestamptz not null default now(),
  unique (company_id, type, code),
  unique (company_id, id)
);

create table attachments (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  table_name text not null,
  row_id bigint not null,
  name text not null,
  path text not null,            -- di disk local, tidak bisa dibuka langsung dari alamat web
  size bigint not null check (size > 0),
  created_by bigint not null default app_user_id() references users,
  created_at timestamptz not null default now(),
  unique (company_id, id)
);
create index on attachments (table_name, row_id);

select setup_tenant_table(t) from unnest(array['records', 'record_lines', 'entries', 'attachments']) t;
select setup_document('records', 'record_lines', '-');
delete from permissions where code like 'records.%'; -- hak aksesnya per modul, misalnya produksi.create

alter table products add column price numeric(18,2) not null default 0 check (price >= 0);
