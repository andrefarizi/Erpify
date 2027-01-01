<?php

namespace App\Finance;

use App\Documents\Writer;
use App\Support\Modules;

/** Jurnal umum yang dibuat dari tombol di halaman keuangan, tersimpan seperti jurnal yang diketik sendiri. */
final class ManualJournal
{
    public function __construct(private readonly Writer $writer, private readonly Ledger $ledger) {}

    /**
     * @param  array<string, float>  $amounts  kode akun => jumlah, debit positif dan kredit negatif
     * @return int id dokumennya
     */
    public function post(string $date, string $text, array $amounts): int
    {
        $accounts = $this->ledger->accounts();
        $doc = Modules::documents()['jurnal-umum'];
        $total = array_sum(array_filter($amounts, fn ($v) => $v > 0));
        $lines = array_map(fn ($code, $v) => ['data' => json_encode(['akun' => "$code {$accounts[$code]->name}", 'keterangan' => $text, 'debit' => max(0, $v), 'kredit' => max(0, -$v)], JSON_UNESCAPED_UNICODE)], array_keys($amounts), $amounts);

        return $this->writer->save($doc, [
            'type' => $doc->type, 'prefix' => $doc->config['prefix'], 'doc_date' => $date, 'party' => $text, 'amount' => $total,
            'data' => json_encode(['tanggal' => $date, 'keterangan' => $text, 'cabang' => session('branch'), 'sumber' => 'Manual', 'debit' => $total, 'kredit' => $total], JSON_UNESCAPED_UNICODE),
        ], $lines, submit: true);
    }
}
