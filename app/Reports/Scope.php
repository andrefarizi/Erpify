<?php

namespace App\Reports;

use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Bulan dan cabang yang dipilih di laporan. */
final readonly class Scope
{
    public Carbon $from;

    public Carbon $until;

    /** @param list<int> $branches  @param array<string, string> $months  @param array<int|string, string> $choices */
    private function __construct(public string $month, public array $branches, public string $branch, public bool $compare, public array $months, public array $choices)
    {
        $today = Period::today();
        $this->from = Carbon::parse("$month-01");
        $this->until = $this->from->isSameMonth($today) ? $today : $this->from->copy()->endOfMonth()->startOfDay();
    }

    public static function from(Request $request, string $ability): self
    {
        $allowed = $request->user()->branchesWith($ability);
        $first = Carbon::parse(DB::table('journal_entries')->min('entry_date') ?? today())->startOfMonth();
        $months = [];
        for ($m = Period::today()->startOfMonth(); $m >= $first && count($months) < 36; $m = $m->copy()->subMonth()) {
            $months[$m->format('Y-m')] = $m->translatedFormat('F Y');
        }
        $month = (string) $request->query('bulan');
        $branch = (string) $request->query('cabang');
        $choices = count($allowed) > 1 ? ['' => 'Semua cabang'] + array_map(fn ($n) => "Cabang $n", $allowed) : array_map(fn ($n) => "Cabang $n", $allowed);

        return new self(isset($months[$month]) ? $month : array_key_first($months), isset($allowed[$branch]) ? [(int) $branch] : array_keys($allowed), isset($allowed[$branch]) ? $branch : '', $request->boolean('banding'), $months, $choices);
    }

    /** Hari pertama dan terakhir bulan sebelumnya. @return array{0: Carbon, 1: Carbon} */
    public function previous(): array
    {
        $start = $this->from->copy()->subMonth();

        return [$start, $start->copy()->endOfMonth()->startOfDay()];
    }

    public function label(?Carbon $month = null): string
    {
        return ($month ?? $this->from)->translatedFormat('F Y');
    }

    /** 1 sampai 28 Desember 2026 */
    public function range(?Carbon $from = null): string
    {
        return ($from ?? $this->from)->day.' sampai '.$this->until->translatedFormat('j F Y');
    }
}
