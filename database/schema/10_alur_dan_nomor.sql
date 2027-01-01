-- Alur persetujuan bertahap dan pola nomor dokumen yang bisa diatur perusahaan.

create table approval_flows (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  doc_type text not null,        -- kunci di config/modules, misalnya pesanan
  is_active boolean not null default true,
  steps jsonb not null default '[]', -- lihat App\Documents\Approvals
  unique (company_id, doc_type)
);

-- Langkah yang harus dilewati satu dokumen, dibuat saat dokumennya diajukan.
create table approval_steps (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  table_name text not null,
  row_id bigint not null,
  step int not null,
  role text not null,
  rule jsonb not null default '{}',
  due_at timestamptz,
  decided_by bigint references users,
  decided_at timestamptz,
  unique (company_id, table_name, row_id, step)
);

create table number_formats (
  company_id bigint not null default app_company_id() references companies,
  doc_type text not null,        -- awalan bawaan, misalnya PO
  prefix text not null check (prefix ~ '^[A-Z0-9]{1,6}$'),
  yearly boolean not null default false, -- urutan mulai lagi setiap tahun, bukan setiap bulan
  primary key (company_id, doc_type),
  unique (company_id, prefix)
);

select setup_tenant_table(t) from unnest(array['approval_flows', 'approval_steps', 'number_formats']) t;
