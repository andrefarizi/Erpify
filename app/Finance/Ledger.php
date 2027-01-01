<?php

namespace App\Finance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Membaca buku besar. Semua laporan keuangan dan ringkasan mengambil saldo dari sini. Debit positif, kredit negatif. */
final class Ledger
{
    /** Kode akun kas dan bank diawali 11 (1110 BCA sampai 1190 kas kecil). */
    private const CASH = "a.code like '11%'";

    /** Akun lawan => kelompok arus kas. Yang tidak disebut masuk ke beban lain. */
    private const FLOWS = [
        'customers' => ['1200', '4100', '4190'], 'suppliers' => ['2100', '2110', '1300', '1400'], 'payroll' => ['5200', '2220'],
        'assets' => ['1500', '1590'], 'loans' => ['2300', '5800'], 'capital' => ['3100'],
    ];

    /** @param list<int> $branches */
    public function __construct(private readonly array $branches) {}

    public static function here(): self
    {
        return new self([(int) session('branch_id')]);
    }

    /** @return Collection<string, float> kode akun => saldo sampai satu tanggal, atau pergerakannya sejak $from */
    public function balances(string $until, ?string $from = null): Collection
    {
        // Jurnal tutup buku mengosongkan akun laba rugi, jadi tidak dihitung saat yang dicari pergerakan satu periode.
        return $this->lines($until, $from)->when($from, fn ($q) => $q->whereRaw("j.source_type is distinct from 'closing'"))
            ->groupBy('a.code')->orderBy('a.code')->selectRaw('a.code, sum(l.debit - l.credit) as total')->pluck('total', 'code')->map(floatval(...));
    }

    /** Menjumlahkan akun anak ke induknya. Akun di $open tetap dirinci. */
    public function rollUp(Collection $balances, array $open = []): Collection
    {
        $parents = $this->accounts()->map(fn ($a) => $a->parent)->filter();
        $out = [];
        foreach ($balances as $code => $amount) {
            while (isset($parents[$code]) && ! in_array($parents[$code], $open)) {
                $code = $parents[$code];
            }
            $out[$code] = ($out[$code] ?? 0) + $amount;
        }
        ksort($out);

        return collect($out);
    }

    /** @return Collection<string, object{id: int, name: string, type: string, parent: ?string}> bagan akun, urut kode */
    public function accounts(): Collection
    {
        return once(fn () => DB::table('accounts')->orderBy('code')->selectRaw("id, code, name, type, data->>'induk' as parent")->get()->keyBy('code'));
    }

    /** @return Collection<int, object{id: int, name: string, code: string, note: string, balance: float, matched: ?string}> rekening aktif beserta saldonya */
    public function banks(string $until): Collection
    {
        $balances = $this->balances($until);

        return DB::table('entries')->where(['type' => 'rekening', 'is_active' => true])->orderBy('id')
            ->selectRaw("id, name, split_part(data->>'akun', ' ', 1) as code, data->>'ket' as note, data->>'terakhir_dicocokkan' as matched")->get()
            ->each(fn ($b) => $b->balance = $balances[$b->code] ?? 0.0);
    }

    public function cash(string $until): float
    {
        return (float) $this->lines($until)->whereRaw(self::CASH)->sum(DB::raw('l.debit - l.credit'));
    }

    /** @return Collection<int, object{code: string, amount: float, month: string, description: string, entry_id: int}> akun lawan dari uang yang masuk (positif) dan keluar (negatif) */
    private function flows(string $from, string $until): Collection
    {
        // Pindah antar rekening tidak punya akun lawan di luar kas, jadi tidak ikut.
        return $this->lines($until, $from)->whereRaw('not '.self::CASH)
            ->whereExists(fn ($q) => $q->from('journal_lines as c')->join('accounts as a', 'a.id', 'c.account_id')->whereColumn('c.entry_id', 'j.id')->whereRaw(self::CASH))
            ->selectRaw("a.code, l.credit - l.debit as amount, to_char(j.entry_date, 'YYYY-MM') as month, j.description, j.id as entry_id")->get()->each(fn ($r) => $r->amount = (float) $r->amount);
    }

    /** @return array{in: float, out: float, ins: int, outs: int} uang masuk dan keluar beserta jumlah transaksinya */
    public function turnover(string $from, string $until): array
    {
        $entries = $this->flows($from, $until)->groupBy('entry_id')->map->sum('amount');
        [$in, $out] = $entries->partition(fn ($v) => $v > 0);

        return ['in' => $in->sum(), 'out' => -$out->sum(), 'ins' => $in->count(), 'outs' => $out->count()];
    }

    /** @return array<string, array{0: float, 1: float}> bulan (2026-12) => masuk, keluar. Bulan terakhir di ujung. */
    public function monthly(Carbon $last, int $months = 6): array
    {
        $first = $last->copy()->startOfMonth()->subMonths($months - 1);
        $found = $this->flows($first->toDateString(), $last->toDateString())->groupBy('month');
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $key = $first->copy()->addMonths($i)->format('Y-m');
            $sums = ($found[$key] ?? collect())->groupBy('entry_id')->map->sum('amount');
            $out[$key] = [$sums->filter(fn ($v) => $v > 0)->sum(), -$sums->filter(fn ($v) => $v < 0)->sum()];
        }

        return $out;
    }

    /** @return array<string, float> kelompok arus kas => jumlah, lihat FLOWS */
    public function cashFlow(string $from, string $until): array
    {
        $parents = $this->accounts();
        $group = function (string $code) use ($parents) {
            foreach (self::FLOWS as $name => $codes) {
                if (in_array($code, $codes, true) || in_array($parents[$code]->parent, $codes, true)) {
                    return $name;
                }
            }

            return 'other';
        };

        return $this->flows($from, $until)->groupBy(fn ($r) => $group($r->code))->map->sum('amount')->all();
    }

    /** Keterangan jurnal akun ini bila di periode itu cuma ada satu, misalnya "Pembelian rak gudang". */
    public function only(string $code, string $from, string $until): ?string
    {
        $names = $this->flows($from, $until)->where('code', $code)->pluck('description')->unique();

        return $names->count() === 1 ? $names->first() : null;
    }

    /** Baris jurnal satu akun beserta anaknya, urut tanggal. */
    public function movements(string $code, string $from, string $until): Collection
    {
        $codes = [$code];
        foreach ($this->accounts() as $child => $account) { // urut kode, jadi anak selalu sesudah induknya
            in_array($account->parent, $codes, true) && $codes[] = (string) $child;
        }

        return $this->lines($until, $from)->whereIn('a.code', $codes)
            ->groupBy('j.id', 'j.number', 'j.entry_date', 'j.description')->orderBy('j.entry_date')->orderBy('j.id')
            ->selectRaw('j.id, j.number, j.entry_date, j.description, greatest(sum(l.debit - l.credit), 0) as debit, greatest(sum(l.credit - l.debit), 0) as credit')->get()->filter(fn ($r) => $r->debit != $r->credit)->values();
    }

    private function lines(string $until, ?string $from = null): Builder
    {
        return DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')
            ->whereIn('j.branch_id', $this->branches)->where('j.entry_date', '<=', $until)->when($from, fn ($q) => $q->where('j.entry_date', '>=', $from));
    }
}
