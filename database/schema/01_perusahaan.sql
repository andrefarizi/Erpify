-- Perusahaan, pengguna, hak akses, dan riwayat perubahan. Butuh PostgreSQL 15 ke atas.
-- Semua berkas di folder ini dijalankan berurutan oleh database/migrations.
--
-- Cara pakai dari aplikasi:
--   * Koneksi aplikasi memakai user yang menjadi anggota role erpify_app, bukan pemilik tabel,
--     supaya Row Level Security berlaku.
--   * Awali setiap transaksi dengan baris ini, setelah memastikan user memang anggota company itu:
--       select set_config('app.company_id', '1', true), set_config('app.user_id', '7', true);
--   * Submit/approve/posting/void cukup dengan UPDATE kolom status. Nomor dokumen, stok, dan jurnal
--     dibuat oleh trigger di transaksi yang sama.

create function app_company_id() returns bigint language sql stable
as $$ select nullif(current_setting('app.company_id', true), '')::bigint $$;

create function app_user_id() returns bigint language sql stable
as $$ select nullif(current_setting('app.user_id', true), '')::bigint $$;

create type doc_status as enum ('draft', 'submitted', 'approved', 'rejected', 'posted', 'void');
create type account_type as enum ('asset', 'liability', 'equity', 'revenue', 'expense');

create table companies (
  id bigint generated always as identity primary key,
  code text not null unique,
  name text not null,
  data jsonb not null default '{}', -- alamat, telepon, dan keterangan lain
  npwp text,
  books_closed_until date, -- tutup buku: transaksi bertanggal <= ini ditolak
  created_at timestamptz not null default now()
);

create table branches (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  code text not null,
  name text not null,
  is_active boolean not null default true,
  data jsonb not null default '{}', -- alamat, telepon, dan keterangan lain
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
  last_login_at timestamptz, -- kosong berarti undangannya belum dipakai
  data jsonb not null default '{}',
  created_at timestamptz not null default now()
);
create unique index on users (lower(email));

-- Tautan untuk membuat kata sandi, dipakai undangan dan lupa kata sandi. Diisi oleh Laravel.
create table password_reset_tokens (
  email text primary key,
  token text not null,
  created_at timestamp
);

create table permissions (code text primary key);

create table roles (
  id bigint generated always as identity primary key,
  company_id bigint not null default app_company_id() references companies,
  name text not null,
  is_active boolean not null default true,
  data jsonb not null default '{}', -- keterangan dan batas nilai persetujuan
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
