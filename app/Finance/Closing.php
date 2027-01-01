<?php

namespace App\Finance;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Tutup buku sebulan untuk seluruh perusahaan: syaratnya, penyusutan, dan jurnal penutupnya. */
final class Closing
{
    /** Dipakai bila umur manfaat aset belum diisi. */
    private const YEARS = 8;

    public readonly Carbon $from;

    public readonly Carbon $until;

    public function __construct(private readonly ManualJournal $journal)
    {
        $closed = DB::table('companies')->value('books_closed_until') ?? Carbon::parse(DB::table('journal_entries')->min('entry_date') ?? today())->startOfMonth()->subDay();
        $this->from = Carbon::parse($closed)->addDay()->startOfMonth();
        $this->until = $this->from->copy()->endOfMonth()->startOfDay();
    }

    /** @return list<array{state: 'done'|'problem'|'waiting'|'locked', title: string, note: string, link: ?string, button: ?string, dialog?: string}> */
    public function steps(): array
    {
        $month = $this->from->translatedFormat('F');
        $steps = [
            $this->documents('goods_receipts', null, ['posted'], 'Semua penerimaan barang sudah diposting', 'penerimaan barang belum diposting', 'penerimaan'),
            $this->documents('records', 'faktur', ['approved', 'posted'], 'Semua faktur penjualan sudah terbit', 'faktur penjualan belum terbit', 'faktur'),
        ];
        $open = DB::table('bank_mutations as m')->join('entries as e', 'e.id', 'm.bank_id')->whereNull('m.record_id')->where('m.tx_date', '<=', $this->until->toDateString())->groupBy('e.id', 'e.name')->orderBy('e.id')->selectRaw('e.id, e.name, count(*) as n')->get();
        foreach ($open as $bank) {
            $steps[] = ['state' => 'problem', 'title' => "Rekening $bank->name belum cocok", 'note' => "$bank->n transaksi perlu dicatat", 'link' => route('reconciliation', ['rekening' => $bank->id]), 'button' => 'Cocokkan sekarang'];
        }
        if ($open->isEmpty()) {
            $steps[] = ['state' => 'done', 'title' => 'Semua rekening sudah cocok', 'note' => DB::table('entries')->where(['type' => 'rekening', 'is_active' => true])->count().' rekening', 'link' => null, 'button' => null];
        }
        $booked = $this->depreciated();
        $assets = $this->assets();
        $steps[] = $booked || $assets->isEmpty()
            ? ['state' => 'done', 'title' => "Penyusutan aset $month sudah dihitung", 'note' => $booked ? rupiah($booked) : 'Tidak ada aset yang perlu disusutkan', 'link' => null, 'button' => null]
            : ['state' => 'waiting', 'title' => "Penyusutan aset $month belum dihitung", 'note' => $assets->count().' aset, perkiraan '.rupiah($assets->sum('amount')), 'link' => null, 'button' => 'Hitung penyusutan', 'dialog' => 'penyusutan'];
        $ready = ! array_filter($steps, fn ($s) => $s['state'] !== 'done');
        $steps[] = ['state' => $ready ? 'done' : 'locked', 'title' => 'Periksa neraca saldo', 'note' => $ready ? 'Debit dan kredit sudah seimbang' : 'Tersedia setelah langkah di atas selesai', 'link' => $ready ? route('reports.show', ['neraca-saldo', 'bulan' => $this->from->format('Y-m')]) : null, 'button' => $ready ? 'Lihat neraca saldo' : null];

        return $steps;
    }

    private function documents(string $table, ?string $type, array $done, string $good, string $bad, string $slug): array
    {
        $rows = DB::table($table)->when($type, fn ($q) => $q->where('type', $type))->whereBetween('doc_date', [$this->from->toDateString(), $this->until->toDateString()])->whereNotIn('status', ['void', 'rejected']);
        $open = (clone $rows)->whereNotIn('status', $done)->count();

        return $open
            ? ['state' => 'problem', 'title' => "$open $bad", 'note' => 'Selesaikan atau hapus drafnya', 'link' => route('documents.index', [$slug, 'bulan' => $this->from->format('Y-m')]), 'button' => 'Lihat daftarnya']
            : ['state' => 'done', 'title' => $good, 'note' => angka($rows->count()).' dokumen', 'link' => null, 'button' => null];
    }

    /** @return Collection<int, object{id: int, amount: float}> penyusutan garis lurus bulan ini untuk aset yang nilainya belum habis */
    public function assets(): Collection
    {
        return DB::table('entries')->where(['type' => 'aset', 'is_active' => true])->get(['id', 'data'])->map(function ($row) {
            $a = json_decode($row->data);
            $left = (float) ($a->nilai_buku ?? $a->harga_beli ?? 0);

            return (object) ['id' => $row->id, 'amount' => ($a->dibeli ?? $a->tanggal_beli ?? '') > $this->until->toDateString() ? 0.0 : min($left, round(($a->harga_beli ?? 0) / (($a->umur_manfaat ?? self::YEARS) * 12))), 'left' => $left, 'used' => (float) ($a->sudah_disusutkan ?? 0)];
        })->filter(fn ($a) => $a->amount > 0)->values();
    }

    private function depreciated(): float
    {
        return (float) DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')->where('a.code', '1590')->whereBetween('j.entry_date', [$this->from->toDateString(), $this->until->toDateString()])->sum('l.credit');
    }

    public function depreciate(): void
    {
        DB::transaction(function () {
            DB::table('companies')->lockForUpdate()->value('id'); // dua orang yang menekan bersamaan tidak menghitung dua kali
            $assets = $this->assets();
            if ($this->depreciated() > 0 || $assets->isEmpty()) {
                return;
            }
            $this->journal->post(min($this->until, today())->toDateString(), 'Penyusutan aset '.$this->from->translatedFormat('F Y'), ['5340' => $assets->sum('amount'), '1590' => -$assets->sum('amount')]);
            foreach ($assets as $a) {
                DB::update('update entries set data = data || jsonb_build_object(\'nilai_buku\', ?::numeric, \'sudah_disusutkan\', ?::numeric) where id = ?', [$a->left - $a->amount, $a->used + $a->amount, $a->id]);
            }
        });
    }

    /** Memindahkan laba bulan ini ke Laba ditahan per cabang, lalu mengunci semua tanggal sampai akhir bulan. */
    public function close(): void
    {
        DB::transaction(function () {
            DB::table('companies')->lockForUpdate()->value('id');
            $sums = DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')->where('j.entry_date', '<=', $this->until->toDateString())->whereIn('a.type', ['revenue', 'expense'])
                ->groupBy('j.branch_id', 'a.id')->havingRaw('sum(l.debit - l.credit) <> 0')->selectRaw('j.branch_id, a.id, sum(l.debit - l.credit) as amount')->get()->groupBy('branch_id');
            $retained = DB::table('accounts')->where('code', '3200')->value('id');
            foreach ($sums as $branch => $rows) {
                $entry = DB::table('journal_entries')->insertGetId(['branch_id' => $branch, 'entry_date' => $this->until->toDateString(), 'description' => 'Tutup buku '.$this->from->translatedFormat('F Y'), 'source_type' => 'closing']);
                $lines = $rows->map(fn ($r) => [$r->id, -$r->amount])->push([$retained, $rows->sum('amount')])->filter(fn ($l) => round($l[1], 2) != 0);
                DB::table('journal_lines')->insert($lines->map(fn ($l) => ['entry_id' => $entry, 'account_id' => $l[0], 'debit' => max(0, round($l[1], 2)), 'credit' => max(0, -round($l[1], 2))])->all());
            }
            DB::table('companies')->update(['books_closed_until' => $this->until->toDateString()]);
        });
    }
}
