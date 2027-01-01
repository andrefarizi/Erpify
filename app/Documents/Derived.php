<?php

namespace App\Documents;

use Illuminate\Support\Carbon;

/** Keterangan yang dihitung dari isian dan baris dokumen saat disimpan. */
final class Derived
{
    public static function fill(DocumentType $doc, array $data, array $lines): array
    {
        $sum = fn (string $key) => array_sum(array_column($lines, $key));

        return match ($doc->type) {
            'cuti' => ['lama' => (int) Carbon::parse($data['mulai'])->diffInDays($data['sampai']) + 1, 'pengganti' => $lines[0]['pengganti'] ?? null] + $data,
            'bbm' => ['liter' => $sum('liter')] + $data,
            'hasil-produksi' => ['bagus' => array_sum(array_map(fn ($l) => $l['hasil'] === 'Barang bagus' ? $l['jumlah'] : 0, $lines)), 'rusak' => array_sum(array_map(fn ($l) => $l['hasil'] === 'Barang bagus' ? 0 : $l['jumlah'], $lines))] + $data,
            'jurnal-umum' => ['debit' => $sum('debit'), 'kredit' => $sum('kredit'), 'sumber' => $data['sumber'] ?? 'Manual'] + $data,
            'lembar-waktu' => ['jam' => $sum('jam'), 'jumlah_jam' => $sum('jam'), 'lembur' => max(0, $sum('jam') - 40)] + $data,
            'pembayaran' => ['tagihan' => count($lines)] + $data,
            'penarikan' => ['pelanggan' => count($lines), 'terkirim' => $sum('dikirim'), 'dimulai' => $data['dimulai'] ?? today()->toDateString()] + $data,
            'rencana-muat' => ['muatan' => $sum('berat'), 'terkirim' => '0/'.count($lines), 'rute_ket' => ($data['kendaraan'] ?? '').', '.count($lines).' titik'] + $data,
            'rencana-produksi' => ['produk' => count($lines), 'jumlah' => $sum('dibuat')] + $data,
            'stok-opname' => ['dihitung' => count(array_filter($lines, fn ($l) => isset($l['hasil_hitung']))).' dari '.count($lines), 'selisih' => $sum('selisih')] + $data,
            'buka-kasir' => ['dibuka' => $data['dibuka'] ?? now()->format('Y-m-d\TH:i'), 'modal_awal' => $sum('jumlah'), 'kasir_ket' => $data['mesin'] ?? null] + $data,
            'permintaan-penawaran' => ['pemasok_diundang' => count($lines), 'diundang' => count($lines), 'jawaban' => count(array_filter($lines, fn ($l) => isset($l['total_penawaran']))).' dari '.count($lines)] + $data,
            'penukaran-poin' => ['hadiah' => $lines[0]['hadiah'] ?? null, 'poin' => $sum('poin')] + $data,
            default => $data,
        };
    }
}
