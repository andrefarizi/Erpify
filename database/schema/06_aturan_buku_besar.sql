-- Aturan jurnal seimbang, periode tutup buku, dan stok tidak minus.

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
  -- Jurnal umum memakai nomor dokumennya sendiri. Jurnal pembatalannya tetap bernomor baru.
  select number into new.number from records r where new.source_type = 'records' and r.id = new.source_id and r.type = 'jurnal-umum' and r.status = 'posted';
  new.number := coalesce(nullif(new.number, ''), next_number(new.branch_id, 'JV', new.entry_date));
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
