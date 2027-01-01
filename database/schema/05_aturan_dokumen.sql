-- Aturan semua dokumen: nomor, perubahan status, kunci, dan riwayat.

-- Polanya AWALAN/CABANG/TAHUN/BULAN/URUT. Awalan dan kapan urutannya mulai lagi bisa diatur di number_formats.
create or replace function next_number(p_branch bigint, p_type text, p_date date) returns text
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  b branches;
  n bigint;
  v_prefix text := p_type;
  v_yearly boolean := false;
begin
  select * into strict b from branches where id = p_branch;
  select prefix, yearly into v_prefix, v_yearly from number_formats where company_id = b.company_id and doc_type = p_type;
  insert into document_sequences as s (company_id, branch_id, doc_type, period, last_number)
  values (b.company_id, b.id, p_type, to_char(p_date, case when v_yearly then 'YYYY' else 'YYYY/MM' end), 1)
  on conflict (branch_id, doc_type, period) do update set last_number = s.last_number + 1
  returning s.last_number into n;
  return format('%s/%s/%s/%s', coalesce(v_prefix, p_type), b.code, to_char(p_date, 'YYYY/MM'), lpad(n::text, greatest(5, length(n::text)), '0'));
end $$;

-- Argumen trigger: prefix nomor, tabel baris. Tabel yang punya kolom prefix memakai isi kolom itu.
create or replace function guard_document() returns trigger language plpgsql as $$
declare
  has_lines boolean;
  ignored text[] := '{status,stage,void_date,void_reason}';
  nested boolean := pg_trigger_depth() > 1; -- diubah oleh posting dokumen lain, misalnya faktur yang dilunasi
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

  if not nested and to_jsonb(new)->>'paid' is distinct from to_jsonb(old)->>'paid' then
    raise exception 'Jumlah yang sudah dibayar hanya berubah lewat dokumen pembayaran';
  end if;

  if new.status = old.status then
    if old.status <> 'draft' and to_jsonb(new) - '{stage,paid}'::text[] is distinct from to_jsonb(old) - '{stage,paid}'::text[] then
      raise exception 'Dokumen % berstatus %, tidak bisa diedit', old.number, old.status;
    end if;
    return new;
  end if;

  if format('%s>%s', old.status, new.status) <> all (array[
    'draft>submitted', 'submitted>draft', 'submitted>approved', 'submitted>rejected', 'approved>void',
    'draft>posted', 'approved>posted', 'posted>void'
  ]) and not (nested and old.status = 'posted' and new.status = 'approved') then
    raise exception 'Status dokumen tidak bisa berubah dari % ke %', old.status, new.status;
  end if;

  if old.status <> 'draft' then
    ignored := ignored || 'paid'::text;
    if to_jsonb(new) - ignored is distinct from to_jsonb(old) - ignored then
      raise exception 'Dokumen % berstatus %, tidak bisa diedit', old.number, old.status;
    end if;
    return new;
  end if;

  execute format('select exists (select from %I where doc_id = $1)', tg_argv[1]) into has_lines using new.id;
  if not has_lines then
    raise exception 'Dokumen belum punya baris';
  end if;
  -- Nomor baru dipakai saat keluar dari draft, jadi draft yang dihapus tidak membuat nomor bolong.
  new.number := coalesce(new.number, next_number(new.branch_id, coalesce(to_jsonb(new)->>'prefix', tg_argv[0]), new.doc_date));
  return new;
end $$;

-- Argumen trigger: tabel dokumen. FOR SHARE mencegah baris berubah tepat saat dokumennya diposting.
create or replace function guard_lines() returns trigger language plpgsql as $$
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

create or replace function write_audit() returns trigger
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

create or replace function forbid_change() returns trigger language plpgsql as $$
begin
  raise exception 'Tabel % hanya bisa ditambah. Koreksi lewat void atau jurnal balik', tg_table_name;
end $$;
