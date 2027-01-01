<?php

namespace App\Finance;

use App\Documents\Writer;
use App\Support\Modules;
use App\Support\Spreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Mencocokkan mutasi dari bank dengan catatan di buku untuk satu rekening. */
final class Reconciliation
{
    /** Selisih hari yang masih dianggap transaksi yang sama. */
    private const DAYS = 3;

    /** Awal tulisan bank => akun lawannya. */
    private const ACCOUNTS = ['BIAYA' => '5350', 'ADM' => '5350', 'PAJAK' => '5350', 'BUNGA' => '4900', 'JASA GIRO' => '4900'];

    public function __construct(private readonly ManualJournal $journal, private readonly Writer $writer, private readonly Ledger $ledger) {}

    /** @return Collection<int, int> id rekening => mutasi yang belum punya pasangan */
    public static function unmatched(): Collection
    {
        return DB::table('bank_mutations')->whereNull('record_id')->groupBy('bank_id')->selectRaw('bank_id, count(*) as n')->pluck('n', 'bank_id');
    }

    /** Mutasi sepekan terakhir, mundur lebih jauh bila masih ada yang belum cocok. */
    public function rows(int $bank): Collection
    {
        $last = DB::table('bank_mutations')->where('bank_id', $bank)->max('tx_date');
        if (! $last) {
            return collect();
        }
        $open = DB::table('bank_mutations')->where('bank_id', $bank)->whereNull('record_id')->min('tx_date');
        $from = min(Carbon::parse($last)->subDays(7)->toDateString(), $open ?? $last);

        return DB::table('bank_mutations as m')->leftJoin('records as r', 'r.id', 'm.record_id')->where('m.bank_id', $bank)->where('m.tx_date', '>=', $from)
            ->orderByDesc('m.tx_date')->orderByDesc('m.id')->get(['m.*', 'r.number', 'r.type'])->each(function ($m) {
                $m->amount = (float) $m->amount;
                $m->account = self::account($m->description);
            });
    }

    /** Akun lawan untuk mutasi yang dibuat bank sendiri, seperti biaya administrasi dan bunga. */
    public static function account(string $text): ?string
    {
        foreach (self::ACCOUNTS as $word => $code) {
            if (str_starts_with(strtoupper($text), $word)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Calon pasangan satu mutasi: catatan di buku yang belum dipakai, lalu faktur atau tagihan yang belum lunas.
     *
     * @return list<array{key: string, number: string, party: string, date: string, amount: float, kind: string}> yang nilainya sama di atas
     */
    public function candidates(object $mutation, ?OpenBills $bills = null): array
    {
        $out = $this->booked($mutation->bank_id)->filter(fn ($r) => round($r->amount, 2) === round($mutation->amount, 2))->map(fn ($r) => ['key' => "catatan:$r->id", 'number' => $r->number, 'party' => $r->party, 'date' => $r->entry_date, 'amount' => abs($r->amount), 'kind' => 'Sudah dicatat'])->values()->all();
        $bills ??= self::bills($mutation->amount);
        $size = abs($mutation->amount);
        foreach ($bills->rows->filter(fn ($b) => $b->rest >= $size)->sortBy(fn ($b) => $b->rest - $size) as $b) {
            $out[] = ['key' => "tagihan:$b->id", 'number' => $b->number, 'party' => $b->party, 'date' => $b->due, 'amount' => $b->rest, 'kind' => 'Belum lunas'];
        }

        return $out;
    }

    public static function bills(float $amount): OpenBills
    {
        return new OpenBills($amount > 0 ? 'faktur' : 'tagihan-pemasok');
    }

    /** Membuat jurnal untuk mutasi yang belum ada di buku. */
    public function book(object $mutation, object $bank, string $account, string $text): void
    {
        DB::transaction(fn () => $this->link($mutation, $this->journal->post($mutation->tx_date, $text, [$bank->code => (float) $mutation->amount, $account => -$mutation->amount])));
    }

    /**
     * Memasangkan mutasi dengan catatan yang sudah ada, atau mencatat pelunasan dari faktur dan tagihan yang dipilih.
     *
     * @return bool salah bila pelunasannya masih menunggu persetujuan, jadi mutasinya belum ditandai cocok
     */
    public function pair(object $mutation, object $bank, string $key): bool
    {
        $choice = collect($this->candidates($mutation))->firstWhere('key', $key) ?? throw ValidationException::withMessages(['pasangan' => 'Pasangan ini sudah tidak tersedia. Pilih yang lain.']);
        [$kind, $id] = explode(':', $key);
        if ($kind === 'catatan') {
            $this->link($mutation, (int) $id);

            return true;
        }
        $in = $mutation->amount > 0;
        $size = abs((float) $mutation->amount);
        $doc = Modules::documents()[$in ? 'uang-masuk' : 'pembayaran'];
        $data = $in
            ? ['pelanggan' => $choice['party'], 'rekening' => $bank->name, 'tanggal_terima' => $mutation->tx_date, 'cara_bayar' => 'Transfer']
            : ['pemasok' => $choice['party'], 'rekening' => $bank->name, 'tanggal_bayar' => $mutation->tx_date, 'cara_bayar' => 'Transfer bank', 'tagihan' => 1];

        return DB::transaction(function () use ($mutation, $doc, $data, $choice, $in, $size) {
            $id = $this->writer->save($doc, ['type' => $doc->type, 'prefix' => $doc->config['prefix'], 'doc_date' => $mutation->tx_date, 'party' => $choice['party'], 'amount' => $size, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)],
                [['data' => json_encode([$in ? 'faktur' : 'tagihan' => $choice['number'], $in ? 'sisa_faktur' : 'sisa_tagihan' => $choice['amount'], 'jatuh_tempo' => $choice['date'], 'dibayar' => $size])]], submit: true);
            $status = DB::table('records')->where('id', $id)->value('status');
            if ($status === 'submitted') {
                return false;
            }
            if ($status === 'approved') {
                $this->writer->move($doc, $id, ['posted']); // uangnya sudah keluar dari bank
            }
            $this->link($mutation, $id);

            return true;
        });
    }

    /** Membaca mutasi dari internet banking, melewati yang sudah pernah diunggah. @return array{0: int, 1: int} mutasi baru dan yang langsung cocok */
    public function import(object $bank, UploadedFile $file): array
    {
        try {
            $rows = $this->parse(Spreadsheet::read($file));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['berkas' => $e->getMessage()]);
        }

        return DB::transaction(function () use ($bank, $rows) {
            $key = fn ($date, $text, $amount) => "$date|$text|".round((float) $amount, 2);
            $known = DB::table('bank_mutations')->where('bank_id', $bank->id)->whereBetween('tx_date', [min(array_column($rows, 0)), max(array_column($rows, 0))])->get()->countBy(fn ($m) => $key($m->tx_date, $m->description, $m->amount))->all();
            $booked = $this->booked($bank->id);
            [$new, $matched] = [0, 0];
            foreach ($rows as [$date, $text, $amount]) {
                if (($known[$key($date, $text, $amount)] ?? 0) > 0) {
                    $known[$key($date, $text, $amount)]--;

                    continue;
                }
                $found = $booked->filter(fn ($r) => round($r->amount, 2) === round($amount, 2) && abs(Carbon::parse($r->entry_date)->diffInDays($date)) <= self::DAYS)->sortBy(fn ($r) => abs(Carbon::parse($r->entry_date)->diffInDays($date)))->keys()->first();
                $record = $found === null ? null : $booked->pull($found);
                DB::table('bank_mutations')->insert(['bank_id' => $bank->id, 'tx_date' => $date, 'description' => $text, 'amount' => $amount, 'record_id' => $record?->id, 'auto' => $record !== null]);
                $new++;
                $matched += $record ? 1 : 0;
            }

            return [$new, $matched];
        });
    }

    private function link(object $mutation, int $record): void
    {
        DB::table('bank_mutations')->where('id', $mutation->id)->whereNull('record_id')->update(['record_id' => $record]) || throw ValidationException::withMessages(['aturan' => 'Mutasi ini sudah dicocokkan orang lain.']);
    }

    /** Dokumen yang mengubah saldo rekening ini dan belum dipasangkan dengan mutasi bank. @return Collection<int, object{id: int, number: string, party: string, entry_date: string, amount: float}> */
    private function booked(int $bank): Collection
    {
        return DB::table('journal_lines as l')->join('journal_entries as j', 'j.id', 'l.entry_id')->join('accounts as a', 'a.id', 'l.account_id')->join('records as r', 'r.id', 'j.source_id')
            ->join('entries as e', fn ($q) => $q->where('e.id', $bank)->whereRaw("a.code = split_part(e.data->>'akun', ' ', 1)"))->where('j.source_type', 'records')->where('r.status', 'posted')->where('j.entry_date', '>=', today()->subDays(120)->toDateString())
            ->whereNotExists(fn ($q) => $q->from('bank_mutations as m')->whereColumn('m.record_id', 'r.id')->where('m.bank_id', $bank))
            ->groupBy('r.id', 'r.number', 'r.party', 'j.entry_date')->orderBy('j.entry_date')->selectRaw('r.id, r.number, r.party, j.entry_date, sum(l.debit - l.credit)::float as amount')->get();
    }

    /** Kolom dikenali dari judulnya: tanggal, keterangan, lalu nilai atau debit dan kredit. Kredit berarti uang masuk. @return non-empty-list<array{0: string, 1: string, 2: float}> */
    private function parse(array $rows): array
    {
        $head = null;
        $out = [];
        foreach ($rows as $n => $row) {
            if ($head === null) {
                $names = array_map(fn ($c) => strtolower(trim($c)), $row);
                $find = fn (string ...$words) => array_key_first(array_filter($names, fn ($name) => in_array($name, $words, true)));
                $map = ['date' => $find('tanggal', 'tgl', 'date'), 'text' => $find('keterangan', 'uraian', 'deskripsi', 'description'), 'amount' => $find('nilai', 'jumlah', 'mutasi', 'amount'), 'out' => $find('debit', 'debet', 'keluar'), 'in' => $find('kredit', 'credit', 'masuk')];
                $head = isset($map['date'], $map['text']) && (isset($map['amount']) || isset($map['in'], $map['out'])) ? $map : null;

                continue;
            }
            $date = $this->date($row[$head['date']] ?? '');
            $amount = $head['amount'] !== null ? $this->number($row[$head['amount']] ?? '') : ($this->number($row[$head['in']] ?? '') ?? 0) - ($this->number($row[$head['out']] ?? '') ?? 0);
            if (! $date || ! $amount) {
                throw new RuntimeException('Baris '.($n + 1).' belum bisa dibaca. Periksa tanggal dan nilainya.');
            }
            $out[] = [$date, mb_substr($row[$head['text']] ?? '', 0, 200) ?: 'Tanpa keterangan', round($amount, 2)];
        }

        return $out ?: throw new RuntimeException('Baris judul harus memuat Tanggal, Keterangan, dan Nilai (atau Debit dan Kredit), lalu minimal satu mutasi di bawahnya.');
    }

    private function date(string $text): ?string
    {
        if (preg_match('/^\d{5}(\.\d+)?$/', $text)) {
            return Carbon::parse('1899-12-30')->addDays((int) $text)->toDateString(); // Excel menyimpan tanggal sebagai jumlah hari
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd/m/y'] as $format) {
            $date = date_create_from_format("!$format", $text);
            if ($date && $date->format($format) === $text) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /** Menerima 2800000, 2.800.000, 2.800.000,00, dan 2,800,000.00. */
    private function number(string $text): ?float
    {
        $text = preg_replace('/[^\d.,-]/', '', $text);
        $decimal = preg_match('/[.,](\d{1,2})$/', $text, $m) ? $m[1] : '';
        $whole = preg_replace('/[.,]/', '', $decimal === '' ? $text : substr($text, 0, -strlen($decimal) - 1));

        return is_numeric($whole) ? (float) ("$whole.".($decimal ?: '0')) : null;
    }
}
