<?php

namespace App\Summaries;

class KualitasSummary extends Summary
{
    public string $title = 'Ringkasan kualitas';

    public string $about = 'Hasil pemeriksaan dan temuan bulan ini';

    public function buttons(): array
    {
        return [['Buat pemeriksaan', 'plus', $this->create('pemeriksaan')]];
    }

    public function tiles(): array
    {
        $month = fn () => $this->docs('pemeriksaan')->where('d.doc_date', '>=', $this->today->copy()->startOfMonth()->toDateString());
        $checked = $month()->whereIn('d.status', ['posted', 'rejected'])->count();
        $today = $this->today->toDateString();
        $due = $this->docs('ketidaksesuaian')->where('d.status', 'approved')->whereRaw("left(d.data->>'batas', 10) <= ?", [$today])->count();
        $causes = $this->docs('ketidaksesuaian')->where('d.status', '<>', 'void')->where('d.doc_date', '>=', $this->today->copy()->startOfMonth()->subMonths(5)->toDateString())
            ->groupByRaw('1')->orderByRaw('2 desc')->limit(5)->selectRaw("regexp_replace(coalesce(d.data->>'barang_ket', 'Lainnya'), '^[0-9]+ \w+ | [0-9,]+( \w+|%)$', '', 'g') as cause, count(*) as n")->pluck('n', 'cause')->mapWithKeys(fn ($n, $k) => [ucfirst($k) => $n]);
        [$labels, $bad] = $this->monthly('pemeriksaan', "count(*) filter (where d.status = 'rejected')", rejected: true);

        return [
            $this->stat('Diperiksa bulan ini', $month()->where('d.status', '<>', 'void')->count(), 'lot barang', $this->list('pemeriksaan')),
            $this->ring('Lolos pertama kali', 'target 96%', $checked ? $month()->where('d.status', 'posted')->count() / $checked * 100 : 100),
            $this->hero('Temuan terbuka', (string) $this->count('ketidaksesuaian', 'approved'), $due ? "$due harus selesai hari ini" : 'Belum ada yang jatuh tempo', $this->latest('ketidaksesuaian', 3, fn ($q) => $q->whereIn('d.status', ['approved', 'posted']))
                ->map(fn ($d) => [($d->data['barang_ket'] ?? $d->party_name), $d->short.($d->state === 'posted' ? ', sudah selesai' : (isset($d->data['batas']) ? ', batas '.(substr($d->data['batas'], 0, 10) === $today ? 'hari ini' : tanggal($d->data['batas'], 'j M')) : '')), $d->data['tingkat'] ?? null, $d->url])->all()),
            $this->ranks('Penyebab temuan', $causes->all()),
            $this->bars('Lot tidak lolos', 'Per bulan', $labels, ['Tidak lolos' => $bad], mark: true),
            $this->stat('Tindakan perbaikan', $this->count('tindakan-perbaikan', 'approved'), $this->count('tindakan-perbaikan', 'late:batas').' lewat batas', $this->list('tindakan-perbaikan')),
            $this->action('Standar mutu', 'clipboard-check', route('masters.index', 'standar-mutu')),
        ];
    }
}
