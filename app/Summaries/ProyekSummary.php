<?php

namespace App\Summaries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProyekSummary extends Summary
{
    public string $title = 'Ringkasan proyek';

    public string $about = 'Kemajuan dan biaya semua proyek';

    public function buttons(): array
    {
        return [['Buat proyek', 'plus', Gate::allows('proyek.create') ? route('masters.create', 'proyek') : null]];
    }

    public function tiles(): array
    {
        $projects = $this->entries('proyek')->filter(fn ($p) => ($p->data['stage'] ?? '') === 'Berjalan')->values();
        $budgets = $this->latest('anggaran-proyek', 50, fn ($q) => $q->where('d.status', 'approved'))->unique('party_name')->keyBy('party_name');
        $used = fn ($p) => (float) rtrim($budgets[$p->name]->data['terpakai'] ?? $p->data['kemajuan'] ?? '0', '%');
        $million = fn ($p) => round(($budgets[$p->name]->amount ?? $p->data['nilai'] ?? 0) / 1e6);
        $short = fn (string $name) => ucfirst(preg_replace('/^(Gudang|Kedai Kopi|Pasang) | tahap/', '', $name));
        $open = $this->docs('tagihan-termin')->where('d.status', 'submitted')->selectRaw('count(*) as n, coalesce(sum(d.amount), 0) as total')->first();
        $sheets = $this->docs('lembar-waktu')->where('d.doc_date', '>=', $this->today->copy()->subDays(7)->toDateString())->whereIn('d.status', ['submitted', 'approved'])->sum(DB::raw(self::num('jam')));
        $team = max(1, $this->docs('lembar-waktu')->where('d.doc_date', '>=', $this->today->copy()->subDays(7)->toDateString())->distinct()->count('d.party'));
        $tight = $projects->filter(fn ($p) => $used($p) >= 90);

        return [
            $this->bars('Anggaran dan biaya nyata', '', $projects->map(fn ($p) => $short($p->name))->all(), ['Anggaran' => $projects->map($million)->all(), 'Biaya nyata' => $projects->map(fn ($p) => round($million($p) * $used($p) / 100))->all()], '3x2'),
            $this->hero('Proyek berjalan', (string) $projects->count(), $tight->isNotEmpty() ? $tight->count().' hampir melewati anggaran' : 'Semua di bawah anggaran', $projects->sortByDesc($used)->take(2)->map(fn ($p) => [$p->name, angka($used($p)).'% anggaran terpakai', null, route('masters.show', ['proyek', $p->id])])->values()->all(), '1x2'),
            $this->stat('Belum ditagih', singkat($open->total, true), "$open->n termin", $this->list('tagihan-termin')),
            $this->ring('Jam kerja terisi', 'pekan ini', min(100, $sheets / ($team * 42) * 100)),
            $this->meters('Kemajuan pekerjaan', $projects->map(fn ($p) => [$p->name, $p->data['kemajuan'] ?? '0%', (float) ($p->data['kemajuan'] ?? 0), route('masters.show', ['proyek', $p->id])])->all()),
            $this->action('Isi lembar waktu', 'clock', $this->create('lembar-waktu')),
            $this->action('Tagih termin', 'file-invoice', $this->create('tagihan-termin')),
        ];
    }
}
