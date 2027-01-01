<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;

/** Buku besar satu akun. Bulan yang ramai dibuka dari lima hari terakhir supaya halamannya tetap ringkas. */
final class GeneralLedger extends Report
{
    private const SHORT = 40;

    public function account(): object
    {
        $accounts = $this->ledger()->accounts();
        $code = (string) $this->request->query('akun');

        return $accounts->has($code) ? (object) ['code' => $code, 'name' => $accounts[$code]->name] : (object) ['code' => '1300', 'name' => $accounts['1300']->name];
    }

    private function start(): string
    {
        $from = $this->scope->from;
        $rows = $this->ledger()->movements($this->account()->code, $from->toDateString(), $this->scope->until->toDateString())->count();

        return $rows > self::SHORT && ! $this->request->boolean('penuh') ? max($from, $this->scope->until->copy()->subDays(4))->toDateString() : $from->toDateString();
    }

    public function subtitle(): string
    {
        $account = $this->account();

        return "$account->code $account->name, ".(int) substr($this->start(), 8).' sampai '.$this->scope->until->translatedFormat('j F Y');
    }

    public function blocks(): array
    {
        $ledger = $this->ledger();
        $code = $this->account()->code;
        $from = $this->start();
        $rows = $ledger->movements($code, $from, $this->scope->until->toDateString());
        $balance = $opening = ($ledger->rollUp($ledger->balances(date('Y-m-d', strtotime("$from -1 day"))), $this->children($code))[$code] ?? 0.0);
        $table = (new Table(['Tanggal' => 110, 'Jurnal' => 210, 'Keterangan' => 0, 'Debit>' => 140, 'Kredit>' => 140, 'Saldo>' => 160], 53))->row([tanggal(date('Y-m-d', strtotime("$from -1 day"))), null, 'Saldo awal', null, null, Cell::bold($opening)]);
        foreach ($rows as $r) {
            $balance += $r->debit - $r->credit;
            $table->row([tanggal($r->entry_date), Cell::doc($r->number, href: route('journals.show', $r->id)), $r->description, $r->debit > 0 ? (float) $r->debit : null, $r->credit > 0 ? (float) $r->credit : null, Cell::bold($balance)]);
        }

        [$first, $last] = $this->scope->previous();
        $change = fn (string $a, string $b) => $ledger->movements($code, $a, $b)->sum(fn ($r) => $r->debit - $r->credit);
        $compare = $this->scope->compare ? [['summary' => [['Perubahan '.$this->scope->label($first), $old = $change($first->toDateString(), $last->toDateString())], ['Perubahan '.$this->scope->label(), $new = $change($this->scope->from->toDateString(), $this->scope->until->toDateString())], ['Selisih', $new - $old]]]] : [];

        return [$table->total([null, null, 'Saldo akhir', (float) $rows->sum('debit'), (float) $rows->sum('credit'), $balance]), ...$compare, ...$from > $this->scope->from->toDateString() ? [['link' => 'Lihat sejak '.$this->scope->from->translatedFormat('j F'), 'href' => $this->request->fullUrlWithQuery(['penuh' => 1])]] : []];
    }

    /** Akun anak dirinci bila yang dibuka memang akun anak, supaya saldonya tidak pindah ke induknya. */
    private function children(string $code): array
    {
        $parent = $this->ledger()->accounts()[$code]->parent;

        return $parent ? [$parent, $this->ledger()->accounts()[$parent]->parent] : [];
    }
}
