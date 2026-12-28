use chrono::NaiveDate;
use rust_decimal::Decimal;
use std::collections::VecDeque;

/// Umur stok satu produk di satu cabang, dengan anggapan barang yang masuk lebih dulu keluar lebih dulu.
#[derive(Default)]
pub struct Layers(VecDeque<(NaiveDate, Decimal)>);

impl Layers {
    pub fn apply(&mut self, date: NaiveDate, mut qty: Decimal) {
        if qty > Decimal::ZERO {
            // Penerimaan bisa dicatat mundur, jadi lapisan tetap diurutkan menurut tanggal.
            let at = self.0.partition_point(|(d, _)| *d <= date);
            self.0.insert(at, (date, qty));
            return;
        }
        qty = -qty;
        while qty > Decimal::ZERO {
            let Some((_, left)) = self.0.front_mut() else {
                return;
            };
            let used = qty.min(*left);
            *left -= used;
            qty -= used;
            if left.is_zero() {
                self.0.pop_front();
            }
        }
    }

    /// Jumlah per umur: 0-30, 31-60, 61-90, di atas 90 hari.
    pub fn add_to(&self, today: NaiveDate, buckets: &mut [Decimal; 4], oldest: &mut i64) {
        for (date, qty) in &self.0 {
            let days = (today - *date).num_days().max(0);
            buckets[match days {
                0..=30 => 0,
                31..=60 => 1,
                61..=90 => 2,
                _ => 3,
            }] += qty;
            *oldest = (*oldest).max(days);
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn day(n: u32) -> NaiveDate {
        NaiveDate::from_ymd_opt(2026, 1, 1).unwrap() + chrono::Days::new(n.into())
    }

    fn run(moves: &[(u32, i64)], today: u32) -> ([Decimal; 4], i64) {
        let mut layers = Layers::default();
        for (d, q) in moves {
            layers.apply(day(*d), Decimal::from(*q));
        }
        let (mut buckets, mut oldest) = (Default::default(), 0);
        layers.add_to(day(today), &mut buckets, &mut oldest);
        (buckets, oldest)
    }

    #[test]
    fn barang_lama_keluar_lebih_dulu() {
        // 10 masuk hari 0, 5 masuk hari 80, 12 keluar: sisa 3 dari yang masuk hari 80
        assert_eq!(
            run(&[(0, 10), (80, 5), (90, -12)], 100),
            ([3.into(), 0.into(), 0.into(), 0.into()], 20)
        );
    }

    #[test]
    fn batas_umur_dan_barang_yang_dicatat_mundur() {
        assert_eq!(
            run(&[(70, 1), (69, 1), (39, 1), (9, 1)], 100),
            ([1.into(), 1.into(), 1.into(), 1.into()], 91)
        );
    }

    #[test]
    fn stok_habis_dan_tanggal_masa_depan() {
        assert_eq!(run(&[(0, 4), (1, -4)], 50), Default::default());
        assert_eq!(
            run(&[(60, 2)], 50),
            ([2.into(), 0.into(), 0.into(), 0.into()], 0)
        );
    }
}
