-- Stok dan jurnal untuk dokumen umum di tabel records: penjualan, kasir, kas, produksi, dan biaya.
-- Setiap jenis ditulis satu kali di post_record(). Baris dokumennya menyebut barang dan rekening dengan nama.

create function account_code(p_company bigint, p_code text) returns bigint language plpgsql stable as $$
declare
  v_id bigint;
begin
  select id into v_id from accounts where company_id = p_company and code = split_part(p_code, ' ', 1);
  if v_id is null then
    raise exception 'Akun % belum ada di bagan akun', p_code;
  end if;
  return v_id;
end $$;

-- Akun buku besar sebuah rekening, dari isian "akun" di data induk rekening.
create function bank_account(p_company bigint, p_name text) returns bigint language plpgsql stable as $$
declare
  v_code text;
begin
  select data->>'akun' into v_code from entries where company_id = p_company and type = 'rekening' and name = p_name;
  if v_code is null then
    raise exception 'Rekening % belum punya akun', coalesce(p_name, '(kosong)');
  end if;
  return account_code(p_company, v_code);
end $$;

-- Gudang dari namanya, atau gudang pertama di cabang itu.
create function record_warehouse(r records, p_name text) returns bigint language sql stable as $$
  select id from warehouses where company_id = r.company_id and branch_id = r.branch_id
  order by (name = p_name) is true desc, id limit 1
$$;

-- Memindahkan stok sesuai baris dokumen dan mengembalikan nilainya (positif). Baris yang bukan barang stok dilewati.
create function move_record_stock(r records, p_warehouse bigint, p_key text, p_sign int) returns numeric language plpgsql as $$
declare
  l record;
  v numeric;
  v_total numeric := 0;
begin
  for l in
    select p.id as product_id, sum((x.data->>p_key)::numeric * coalesce(u.factor, 1)) as qty,
      coalesce((select value / nullif(b.qty, 0) from stock_balances b where b.warehouse_id = p_warehouse and b.product_id = p.id), 0) as cost
    from record_lines x
    join products p on p.company_id = r.company_id and p.name = coalesce(x.data->>'barang', x.data->>'bahan')
    left join units n on n.company_id = r.company_id and n.name = x.data->>'satuan'
    left join product_units u on u.product_id = p.id and u.unit_id = n.id
    where x.doc_id = r.id and coalesce((x.data->>p_key)::numeric, 0) > 0
    group by p.id order by p.id
  loop
    insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id)
    values (r.company_id, p_warehouse, l.product_id, p_sign * l.qty, case when p_sign > 0 then round(l.cost * l.qty, 2) else 0 end, r.doc_date, 'records', r.id)
    returning abs(value) into v;
    v_total := v_total + v;
  end loop;
  return v_total;
end $$;

-- Mengurangi sisa faktur atau tagihan yang disebut di baris pembayaran. p_sign -1 dipakai saat pembayarannya dibatalkan.
create function apply_payment(r records, p_type text, p_key text, p_sign int) returns void language plpgsql as $$
declare
  l record;
  d records;
begin
  for l in select data->>p_key as number, sum((data->>'dibayar')::numeric) as paid from record_lines where doc_id = r.id and data->>p_key is not null group by 1 order by 1 loop
    select * into d from records where company_id = r.company_id and number = l.number and type = p_type for update;
    if not found or d.status not in ('approved', 'posted') then
      raise exception '% belum bisa dibayar', coalesce(l.number, 'Dokumen');
    end if;
    if d.paid + p_sign * l.paid > d.amount + 1 then
      raise exception 'Pembayaran % melebihi sisanya, tinggal %', l.number, trim_scale(d.amount - d.paid);
    end if;
    update records set paid = d.paid + p_sign * l.paid, stage = case when d.paid + p_sign * l.paid between 1 and d.amount - 1.01 then 'Dibayar sebagian' end,
      status = case when d.paid + p_sign * l.paid >= d.amount - 1 then 'posted' else 'approved' end::doc_status
    where id = d.id;
  end loop;
end $$;

create function post_record() returns trigger
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  c bigint := new.company_id;
  amount numeric := coalesce(new.amount, 0);
  net numeric := round(coalesce(new.amount, 0) / 1.11, 2); -- semua harga jual dan beli kena PPN 11%
  v numeric := 0;
  text_ text;
  acc bigint[];
  amt numeric[];
  reached boolean := new.status::text || ':' || new.type = any (array[
    'approved:faktur', 'approved:tagihan-pemasok', 'approved:surat-jalan', 'approved:tagihan-termin', 'posted:tagihan-termin', 'posted:uang-masuk', 'posted:pembayaran', 'posted:transaksi',
    'posted:retur-penjualan', 'posted:retur-pembelian', 'posted:retur-kasir', 'posted:klaim', 'posted:pengembalian-dana', 'posted:bbm', 'posted:servis', 'posted:suku-cadang',
    'posted:pemakaian-bahan', 'posted:hasil-produksi', 'posted:jurnal-umum', 'posted:gaji']);
  gudang bigint;
  tunai bigint;
begin
  if new.status = 'void' then
    if new.type = 'uang-masuk' and old.status = 'posted' then perform apply_payment(new, 'faktur', 'faktur', -1); end if;
    if new.type = 'pembayaran' and old.status = 'posted' then perform apply_payment(new, 'tagihan-pemasok', 'tagihan', -1); end if;
    if new.paid > 0 then
      raise exception '% sudah dibayar. Batalkan pembayarannya dulu', new.number;
    end if;
    -- Jurnalnya dibalik persis. Selisih harga pokok barang yang keluar lagi masuk ke selisih nilai persediaan.
    select coalesce(sum(value), 0) into v from stock_movements where source_type = 'records' and source_id = new.id;
    v := v + coalesce(reverse_stock('records', new.id, new.void_date), 0);
    select array_agg(l.account_id order by l.id), array_agg(l.credit - l.debit order by l.id) into acc, amt
    from journal_lines l join journal_entries j on j.id = l.entry_id where j.source_type = 'records' and j.source_id = new.id;
    if acc is not null then
      if v <> 0 then
        acc := acc || array[posting_account(c, 'inventory'), posting_account(c, 'inventory_variance')];
        amt := amt || array[v, -v];
      end if;
      perform post_journal(c, new.branch_id, new.void_date, 'Batal ' || new.number, 'records', new.id, acc, amt);
    end if;
    return null;
  end if;
  if not reached or old.status = 'posted' then
    return null; -- posted ke approved berarti pembayarannya dibatalkan, jurnal dokumennya tetap
  end if;

  text_ := initcap(split_part(new.type, '-', 1)) || ' ' || new.number;
  gudang := record_warehouse(new, coalesce(new.data->>'gudang', new.data->>'dari_gudang', new.data->>'masuk_ke_gudang'));
  case new.type
    when 'faktur' then
      text_ := 'Faktur ' || new.number || ', ' || new.party;
      acc := array[account_code(c, '1200'), account_code(c, '4100'), account_code(c, '2210')];
      amt := array[amount, -net, net - amount];
    when 'tagihan-pemasok' then
      text_ := 'Tagihan ' || new.number || ', ' || new.party;
      acc := array[posting_account(c, 'grni'), account_code(c, '2210'), account_code(c, '2100')];
      amt := array[net, amount - net, -amount];
    when 'tagihan-termin' then
      text_ := case new.status when 'approved' then 'Tagihan termin ' else 'Termin dibayar ' end || new.number;
      if new.status = 'approved' then
        acc := array[account_code(c, '1200'), account_code(c, '4100'), account_code(c, '2210')];
        amt := array[amount, -net, net - amount];
      else
        acc := array[bank_account(c, 'BCA Operasional'), account_code(c, '1200')];
        amt := array[amount, -amount];
      end if;
    when 'uang-masuk' then
      text_ := 'Uang masuk ' || new.number || ', ' || new.party;
      perform apply_payment(new, 'faktur', 'faktur', 1);
      acc := array[bank_account(c, new.data->>'rekening'), account_code(c, '1200')];
      amt := array[amount, -amount];
    when 'pembayaran' then
      text_ := 'Pembayaran ' || new.number || ', ' || new.party;
      perform apply_payment(new, 'tagihan-pemasok', 'tagihan', 1);
      v := coalesce((new.data->>'biaya_transfer')::numeric, 0);
      acc := array[account_code(c, '2100'), account_code(c, '5350'), bank_account(c, new.data->>'rekening')];
      amt := array[amount - v, v, -amount];
    when 'surat-jalan' then
      text_ := 'Pengiriman ' || new.number || ', ' || new.party;
      v := move_record_stock(new, gudang, 'dikirim', -1);
      acc := array[account_code(c, '5100'), posting_account(c, 'inventory')];
      amt := array[v, -v];
    when 'transaksi', 'retur-kasir' then
      select record_warehouse(new, data->>'gudang_asal_barang') into gudang from entries where company_id = c and type = 'mesin-kasir' and name = new.data->>'mesin';
      gudang := coalesce(gudang, record_warehouse(new, null));
      tunai := case when new.data->>'bayar' like 'Piutang%' then account_code(c, '1200') when new.data->>'bayar' in ('QRIS', 'Kartu debit') then bank_account(c, 'Mandiri Penjualan') else bank_account(c, 'Kas kecil') end;
      if new.type = 'transaksi' then
        text_ := 'Penjualan kasir ' || new.number;
        v := move_record_stock(new, gudang, 'jumlah', -1);
        acc := array[tunai, account_code(c, '4100'), account_code(c, '2210'), account_code(c, '5100'), posting_account(c, 'inventory')];
        amt := array[amount, -net, net - amount, v, -v];
      else
        text_ := 'Retur kasir ' || new.number;
        v := move_record_stock(new, gudang, 'jumlah', 1);
        acc := array[account_code(c, '4190'), account_code(c, '2210'), tunai, posting_account(c, 'inventory'), account_code(c, '5100')];
        amt := array[net, amount - net, -amount, v, -v];
      end if;
    when 'retur-penjualan' then
      text_ := 'Retur penjualan ' || new.number || ', ' || new.party;
      v := move_record_stock(new, gudang, 'jumlah', 1);
      acc := array[account_code(c, '4190'), account_code(c, '2210'), account_code(c, '1200'), posting_account(c, 'inventory'), account_code(c, '5100')];
      amt := array[net, amount - net, -amount, v, -v];
    when 'retur-pembelian' then
      text_ := 'Retur pembelian ' || new.number || ', ' || new.party;
      v := move_record_stock(new, gudang, 'jumlah', -1);
      acc := array[account_code(c, '2100'), account_code(c, '2210'), posting_account(c, 'inventory'), posting_account(c, 'inventory_variance')];
      amt := array[amount, net - amount, -v, v - net];
    when 'pengembalian-dana' then
      text_ := 'Pengembalian dana ' || new.number || ', ' || new.party;
      acc := array[account_code(c, '4190'), account_code(c, '2210'), bank_account(c, 'BCA Operasional')];
      amt := array[net, amount - net, -amount];
    when 'klaim' then
      text_ := 'Klaim ' || new.number || ', ' || coalesce(new.data->>'karyawan', new.party);
      acc := array[account_code(c, '5350'), bank_account(c, case when new.data->>'dibayar_lewat' = 'Kas kecil' then 'Kas kecil' else 'BRI Gaji' end)];
      amt := array[amount, -amount];
    when 'bbm', 'servis' then
      text_ := case new.type when 'bbm' then 'BBM ' else 'Servis ' end || new.number || ', ' || new.party;
      acc := array[account_code(c, '5320'), bank_account(c, case new.type when 'bbm' then 'Kas kecil' else 'BCA Operasional' end)];
      amt := array[amount, -amount];
    when 'suku-cadang', 'pemakaian-bahan' then
      text_ := case new.type when 'suku-cadang' then 'Suku cadang ' else 'Pemakaian bahan ' end || new.number;
      v := move_record_stock(new, gudang, case new.type when 'suku-cadang' then 'jumlah' else 'diambil' end, -1);
      acc := array[account_code(c, case new.type when 'suku-cadang' then '5350' else '1350' end), posting_account(c, 'inventory')];
      amt := array[v, -v];
    when 'hasil-produksi' then
      text_ := 'Hasil produksi ' || new.number || ', ' || new.party;
      insert into stock_movements (company_id, warehouse_id, product_id, qty, value, moved_on, source_type, source_id)
      select c, gudang, p.id, (new.data->>'bagus')::numeric, round(amount, 2), new.doc_date, 'records', new.id
      from products p where p.company_id = c and p.name = new.data->>'produk' and (new.data->>'bagus')::numeric > 0
      returning value into v;
      acc := array[posting_account(c, 'inventory'), account_code(c, '1350')];
      amt := array[coalesce(v, 0), -coalesce(v, 0)];
    when 'gaji' then
      if exists (select from journal_entries where source_type = 'records' and source_id = new.id) then
        return null; -- bebannya sudah dijurnal lebih dulu
      end if;
      text_ := 'Gaji karyawan ' || new.party;
      acc := array[account_code(c, '5200'), account_code(c, '2220'), account_code(c, '2250'), bank_account(c, 'BRI Gaji')];
      select array[sum((data->>'dibayar')::numeric + (data->>'pph21')::numeric + (data->>'potongan')::numeric), -sum((data->>'pph21')::numeric), -sum((data->>'potongan')::numeric), -sum((data->>'dibayar')::numeric)] into amt
      from record_lines where doc_id = new.id;
    when 'jurnal-umum' then
      text_ := coalesce(new.data->>'keterangan', 'Jurnal umum');
      select array_agg(account_code(c, data->>'akun') order by id), array_agg(coalesce((data->>'debit')::numeric, 0) - coalesce((data->>'kredit')::numeric, 0) order by id) into acc, amt
      from record_lines where doc_id = new.id;
  end case;
  perform post_journal(c, new.branch_id, new.doc_date, text_, 'records', new.id, acc, amt);
  return null;
end $$;

alter table records add column paid numeric(18,2) not null default 0; -- yang sudah dibayar, hanya diubah apply_payment()
create trigger post after update of status on records
  for each row when (old.status <> new.status and new.status in ('approved', 'posted', 'void')) execute function post_record();
