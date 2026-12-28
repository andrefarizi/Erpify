//! Laporan yang harus membaca semua mutasi dari awal. Dipanggil Laravel lewat HTTP di komputer yang sama.

mod aging;

use aging::Layers;
use axum::{
    Json, Router,
    extract::{Query, Request, State},
    http::{StatusCode, header::AUTHORIZATION},
    middleware::{self, Next},
    response::{IntoResponse, Response},
    routing::get,
};
use chrono::NaiveDate;
use rust_decimal::Decimal;
use serde::{Deserialize, Serialize};
use std::{collections::BTreeMap, env};
use tokio_postgres::{Client, Config, NoTls, Transaction};

#[derive(Clone)]
struct App {
    db: Config,
    token: String,
}

#[derive(Deserialize)]
struct Params {
    company_id: i64,
    branch_id: i64,
    as_of: Option<NaiveDate>,
}

struct Failure(tokio_postgres::Error);

impl From<tokio_postgres::Error> for Failure {
    fn from(e: tokio_postgres::Error) -> Self {
        Self(e)
    }
}

impl IntoResponse for Failure {
    fn into_response(self) -> Response {
        eprintln!("galat database: {:?}", self.0); // rincian hanya di log, tidak dikirim keluar
        (StatusCode::INTERNAL_SERVER_ERROR, "Laporan gagal dihitung").into_response()
    }
}

#[derive(Serialize)]
struct AgingRow {
    product_id: i64,
    sku: String,
    name: String,
    qty: Decimal,
    buckets: [Decimal; 4],
    oldest_days: i64,
}

#[derive(Serialize)]
struct Aging {
    rows: Vec<AgingRow>,
}

#[derive(Serialize)]
struct Integrity {
    movements: usize,
    entries: i64,
    problems: Vec<String>,
}

impl App {
    // shortcut: satu koneksi per permintaan, pakai pool kalau laporan dibuka puluhan orang bersamaan
    async fn connect(&self) -> Result<Client, tokio_postgres::Error> {
        let (client, connection) = self.db.connect(NoTls).await?;
        tokio::spawn(async move {
            if let Err(e) = connection.await {
                eprintln!("koneksi database putus: {e}");
            }
        });
        Ok(client)
    }
}

/// Semua query mengikuti Row Level Security perusahaan ini dan membaca satu titik waktu yang sama.
async fn tenant(
    client: &mut Client,
    company: i64,
) -> Result<Transaction<'_>, tokio_postgres::Error> {
    let tx = client
        .build_transaction()
        .isolation_level(tokio_postgres::IsolationLevel::RepeatableRead)
        .read_only(true)
        .start()
        .await?;
    tx.execute(
        "select set_config('app.company_id', $1, true)",
        &[&company.to_string()],
    )
    .await?;
    Ok(tx)
}

async fn stock_aging(
    State(app): State<App>,
    Query(p): Query<Params>,
) -> Result<Json<Aging>, Failure> {
    let today = p.as_of.unwrap_or_else(|| chrono::Local::now().date_naive());
    let mut client = app.connect().await?;
    let tx = tenant(&mut client, p.company_id).await?;
    let mut layers: BTreeMap<i64, Layers> = BTreeMap::new();
    // Transfer di dalam satu cabang dilewati, karena pindah gudang tidak membuat barang menjadi baru.
    let movements = tx
        .query(
            "select m.product_id, m.moved_on, m.qty
             from stock_movements m join warehouses w on w.id = m.warehouse_id
             where w.branch_id = $1 and m.moved_on <= $2 and not (m.source_type = 'stock_transfers' and exists (
               select from stock_transfers t join warehouses a on a.id = t.warehouse_id join warehouses b on b.id = t.to_warehouse_id
               where t.id = m.source_id and a.branch_id = b.branch_id))
             order by m.id",
            &[&p.branch_id, &today],
        )
        .await?;
    for row in &movements {
        layers
            .entry(row.get(0))
            .or_default()
            .apply(row.get(1), row.get(2));
    }
    let names: BTreeMap<i64, (String, String)> = tx
        .query("select id, sku, name from products", &[])
        .await?
        .iter()
        .map(|r| (r.get(0), (r.get(1), r.get(2))))
        .collect();

    let mut rows = Vec::new();
    for (product_id, layer) in layers {
        let (mut buckets, mut oldest_days): ([Decimal; 4], i64) = Default::default();
        layer.add_to(today, &mut buckets, &mut oldest_days);
        let qty: Decimal = buckets.iter().sum();
        if !qty.is_zero() {
            let (sku, name) = names[&product_id].clone();
            rows.push(AgingRow {
                product_id,
                sku,
                name,
                qty,
                buckets,
                oldest_days,
            });
        }
    }
    rows.sort_by_key(|r| std::cmp::Reverse(r.oldest_days));
    Ok(Json(Aging { rows }))
}

async fn integrity(
    State(app): State<App>,
    Query(p): Query<Params>,
) -> Result<Json<Integrity>, Failure> {
    let mut client = app.connect().await?;
    let tx = tenant(&mut client, p.company_id).await?;
    let mut problems = Vec::new();

    let mut sums: BTreeMap<(i64, i64), (Decimal, Decimal)> = BTreeMap::new();
    let mut low = Vec::new();
    let movements = tx.query("select m.warehouse_id, m.product_id, m.qty, m.value from stock_movements m order by m.id", &[]).await?;
    for row in &movements {
        let key = (row.get(0), row.get(1));
        let sum = sums.entry(key).or_default();
        sum.0 += row.get::<_, Decimal>(2);
        sum.1 += row.get::<_, Decimal>(3);
        if sum.0.is_sign_negative() && !sum.0.is_zero() && !low.contains(&key) {
            low.push(key);
        }
    }
    for (w, p) in low {
        problems.push(format!("Stok produk {p} di gudang {w} pernah minus"));
    }
    let mut stock_value = Decimal::ZERO;
    for row in tx
        .query(
            "select warehouse_id, product_id, qty, value from stock_balances",
            &[],
        )
        .await?
    {
        let key: (i64, i64) = (row.get(0), row.get(1));
        let saved: (Decimal, Decimal) = (row.get(2), row.get(3));
        stock_value += saved.1;
        if sums.remove(&key).unwrap_or_default() != saved {
            problems.push(format!(
                "Saldo stok produk {} di gudang {} tidak sama dengan mutasinya",
                key.1, key.0
            ));
        }
    }
    for (w, p) in sums.into_keys() {
        problems.push(format!(
            "Produk {p} di gudang {w} punya mutasi tetapi tidak punya saldo"
        ));
    }

    for row in tx.query("select e.number from journal_entries e join journal_lines l on l.entry_id = e.id group by e.id, e.number having sum(l.debit) <> sum(l.credit) order by e.id", &[]).await? {
        problems.push(format!("Jurnal {} tidak seimbang", row.get::<_, String>(0)));
    }
    let ledger: Decimal = tx.query_one("select coalesce(sum(l.debit - l.credit), 0) from journal_lines l join posting_accounts a on a.account_id = l.account_id and a.purpose = 'inventory'", &[]).await?.get(0);
    if ledger != stock_value {
        problems.push(format!(
            "Nilai stok {stock_value} berbeda dari akun persediaan {ledger}"
        ));
    }
    let entries = tx
        .query_one("select count(*) from journal_entries", &[])
        .await?
        .get(0);
    Ok(Json(Integrity {
        movements: movements.len(),
        entries,
        problems,
    }))
}

async fn authorize(State(app): State<App>, request: Request, next: Next) -> Response {
    let given = request
        .headers()
        .get(AUTHORIZATION)
        .and_then(|h| h.to_str().ok())
        .and_then(|h| h.strip_prefix("Bearer "))
        .unwrap_or_default();
    // Dibandingkan sampai habis supaya lamanya tidak membocorkan isi token.
    let same = given.len() == app.token.len()
        && given
            .bytes()
            .zip(app.token.bytes())
            .fold(0, |acc, (a, b)| acc | (a ^ b))
            == 0;
    if same {
        next.run(request).await
    } else {
        StatusCode::UNAUTHORIZED.into_response()
    }
}

/// Membaca .env milik Laravel supaya pengaturan database cukup ditulis sekali.
fn setting(name: &str) -> Option<String> {
    env::var(name).ok().or_else(|| {
        let file = ["../.env", ".env"]
            .iter()
            .find_map(|p| std::fs::read_to_string(p).ok())?;
        file.lines().find_map(|l| {
            l.strip_prefix(name)?
                .strip_prefix('=')
                .map(|v| v.trim().trim_matches('"').to_owned())
        })
    })
}

#[tokio::main]
async fn main() -> Result<(), Box<dyn std::error::Error>> {
    let need = |name: &str| {
        setting(name)
            .filter(|v| !v.is_empty())
            .ok_or(format!("{name} belum diisi di .env"))
    };
    let mut db = Config::new();
    db.host(need("DB_HOST")?)
        .port(need("DB_PORT")?.parse()?)
        .dbname(need("DB_DATABASE")?)
        .user(need("DB_USERNAME")?)
        .password(need("DB_PASSWORD")?);
    let app = App {
        db,
        token: need("ENGINE_TOKEN")?,
    };
    let address = need("ENGINE_URL")?
        .trim_start_matches("http://")
        .trim_end_matches('/')
        .to_owned();

    let router = Router::new()
        .route("/stock-aging", get(stock_aging))
        .route("/integrity", get(integrity))
        .layer(middleware::from_fn_with_state(app.clone(), authorize))
        .with_state(app);
    let listener = tokio::net::TcpListener::bind(&address).await?;
    println!("Mesin hitung berjalan di http://{address}");
    axum::serve(listener, router)
        .with_graceful_shutdown(async {
            tokio::signal::ctrl_c().await.ok();
        })
        .await?;
    Ok(())
}
