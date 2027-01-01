<?php

namespace App\Documents;

use App\Support\Field;
use Illuminate\Support\Facades\DB;

/** Riwayat perubahan satu dokumen atau data induk, dibaca dari audit_logs. */
final class ChangeLog
{
    private const HIDDEN = ['id', 'company_id', 'branch_id', 'created_by', 'created_at', 'type', 'prefix', 'number', 'party', 'data', 'void_date', 'source_id', 'stage', 'last_login_at', 'notifikasi_dibaca', 'notifikasi_mati', 'angka', 'terkait', 'ringkas', 'logo', 'steps', 'terpakai', 'piutang', 'hutang', 'books_closed_until'];

    private const NAMES = ['doc_date' => 'Tanggal', 'amount' => 'Nilai', 'void_reason' => 'Alasan pembatalan', 'note' => 'Catatan', 'is_active' => 'Status', 'status' => 'Status'];

    /**
     * @param  array<string, Field>  $fields
     * @param  array<string, string>  $labels  status => tulisannya
     * @return list<object{at: string, who: string, what: string, before: string, after: string}> terbaru di atas
     */
    public static function rows(string $table, int $id, array $fields, array $labels = []): array
    {
        $out = [];
        $add = function ($log, string $what, string $before, string $after) use (&$out) {
            $out[] = (object) ['at' => $log->created_at, 'who' => $log->name ?? 'Sistem', 'what' => $what, 'before' => $before, 'after' => $after];
        };
        $logs = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')->where(['a.table_name' => $table, 'a.row_id' => $id])
            ->orderByDesc('a.id')->limit(200)->get(['a.action', 'a.old_data', 'a.new_data', 'a.created_at', 'u.name']);
        foreach ($logs as $log) {
            if ($log->action === 'INSERT') {
                $add($log, $labels ? 'Dokumen dibuat' : 'Data dibuat', '-', $labels ? $labels['draft'] : 'Aktif');
            }
            foreach ($log->action === 'UPDATE' ? self::changes($log, $fields, $labels) : [] as [$what, $before, $after]) {
                $add($log, "$what diubah", $before, $after);
            }
        }
        $files = DB::table('attachments as a')->join('users as u', 'u.id', 'a.created_by')->where(['a.table_name' => $table, 'a.row_id' => $id])->get(['a.created_at', 'u.name', 'a.name as file']);
        foreach ($files as $file) {
            $add($file, 'Lampiran ditambahkan', '-', $file->file);
        }
        usort($out, fn ($a, $b) => strcmp($b->at, $a->at));

        return $out;
    }

    /**
     * Langkah persetujuan untuk panel di kanan: siapa mengajukan dan siapa memutuskan.
     *
     * @return list<object{name: string, text: string, tone: string, icon: string}>
     */
    public static function steps(DocumentType $doc, int $id): array
    {
        $words = ['submitted' => 'Mengajukan', 'approved' => 'Menyetujui', 'rejected' => 'Menolak', 'posted' => $doc->flow === 'approval' ? 'Menyelesaikan' : 'Memeriksa dan memposting', 'void' => 'Membatalkan'];
        $logs = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')->where(['a.table_name' => $doc->table, 'a.row_id' => $id, 'a.action' => 'UPDATE'])
            ->whereRaw("a.old_data->>'status' <> a.new_data->>'status'")->orderBy('a.id')->selectRaw("a.created_at, u.name, a.new_data->>'status' as status")->get();
        $steps = [];
        foreach ($logs as $log) {
            if ($log->status === 'draft') {
                $steps = []; // dikembalikan untuk direvisi, persetujuan dimulai dari awal

                continue;
            }
            $bad = in_array($log->status, ['rejected', 'void'], true);
            $steps[] = (object) ['name' => $log->name ?? 'Sistem', 'text' => $words[$log->status].', '.tanggal($log->created_at, 'j M H.i'), 'tone' => $bad ? 'merah' : 'hijau', 'icon' => $bad ? 'x' : 'check'];
        }

        return $steps;
    }

    /**
     * Isian yang berubah di satu catatan audit_logs.
     *
     * @param  array<string, Field>  $fields
     * @param  array<string, string>  $labels
     * @return list<array{0: string, 1: string, 2: string}> nama isian, sebelum, sesudah
     */
    public static function changes(object $log, array $fields, array $labels = []): array
    {
        [$old, $new] = [self::flat($log->old_data), self::flat($log->new_data)];
        $out = [];
        foreach ($new as $key => $value) {
            if (in_array($key, self::HIDDEN, true) || $value === ($old[$key] ?? null)) {
                continue;
            }
            $show = fn ($v) => match (true) {
                $key === 'status' => $labels[$v] ?? '-',
                $key === 'is_active' => $v ? 'Aktif' : 'Nonaktif',
                isset($fields[$key]) => $fields[$key]->show($v),
                $key === 'amount' => $v === null ? '-' : rupiah($v),
                $key === 'doc_date' => tanggal($v),
                default => is_scalar($v) && $v !== '' ? (string) $v : '-',
            };
            $out[] = [isset($fields[$key]) ? $fields[$key]->label : self::NAMES[$key] ?? ucfirst(str_replace('_', ' ', $key)), $show($old[$key] ?? null), $show($value)];
        }

        return $out;
    }

    private static function flat(?string $json): array
    {
        $row = json_decode($json ?? '{}', true);

        return (json_decode(is_string($row['data'] ?? null) ? $row['data'] : json_encode($row['data'] ?? []), true) ?: []) + $row;
    }
}
