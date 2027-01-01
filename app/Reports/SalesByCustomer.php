<?php

namespace App\Reports;

use App\Support\Cell;
use App\Support\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class SalesByCustomer extends Report
{
    public function blocks(): array
    {
        $now = $this->customers($this->scope->from->toDateString(), $this->scope->until->toDateString());
        $before = $this->scope->compare ? $this->customers(...array_map(fn ($d) => $d->toDateString(), $this->scope->previous()))->pluck('net', 'party') : null;
        $ids = DB::table('partners')->where('is_customer', true)->pluck('id', 'name');
        $total = $now->sum('net');
        $table = new Table(['Pelanggan' => 0, 'Transaksi>' => 110, 'Penjualan>' => 160] + ($before ? [$this->scope->label($this->scope->previous()[0]).'>' => 160] : []) + ['Rata-rata>' => 150, 'Bagian>' => 100], 45);
        foreach ($now as $c) {
            $table->row([isset($ids[$c->party]) ? Cell::link($c->party, route('masters.show', ['pelanggan', $ids[$c->party]])) : Cell::bold($c->party), angka($c->n), $c->net, ...$before ? [Cell::muted((float) ($before[$c->party] ?? 0))] : [], $c->net / $c->n, round($c->net / max(1, $total) * 100).'%']);
        }

        return [$table->total(['Total', angka($now->sum('n')), $total, ...$before ? [$before->sum()] : [], null, '100%'])];
    }

    private function customers(string $from, string $until): Collection
    {
        return DB::query()->fromSub(Sales::lines($this->scope, $from, $until), 's')->groupBy('s.party')->orderByRaw('sum(s.net) desc')->selectRaw('s.party, count(distinct s.id) as n, sum(s.net) as net')->get()->each(fn ($r) => $r->net = (float) $r->net);
    }
}
