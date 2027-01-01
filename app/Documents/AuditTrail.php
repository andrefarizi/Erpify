<?php

namespace App\Documents;

use App\Support\Modules;
use App\Support\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Menerjemahkan audit_logs menjadi kalimat: data apa, milik siapa, dan isian mana yang berubah. */
final class AuditTrail
{
    private const TABLES = ['companies' => 'Perusahaan', 'approval_flows' => 'Alur persetujuan', 'number_formats' => 'Nomor dokumen', 'attachments' => 'Lampiran', 'role_permissions' => 'Hak akses', 'user_roles' => 'Peran pengguna'];

    /**
     * Perubahan terakhir di beberapa tabel, satu baris untuk tiap data, sebagai isi kotak ringkasan.
     *
     * @param  list<string>  $tables
     * @return list<array{0: string, 1: string, 2: string, 3: ?string}> nama, yang berubah dan pelakunya, waktu, alamat
     */
    public function recent(array $tables, int $limit): array
    {
        $today = Period::today();
        $seen = $out = [];
        foreach (DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')->whereIn('a.table_name', $tables)->whereRaw("(a.action <> 'UPDATE' or a.new_data - 'last_login_at' <> a.old_data - 'last_login_at')")->orderByDesc('a.created_at')->orderByDesc('a.id')->limit(60)->get(['a.*', 'u.name as who']) as $log) {
            $line = $this->lines($log)[0];
            if (isset($seen["$line->kind $line->name"]) || count($out) === $limit) {
                continue;
            }
            $seen["$line->kind $line->name"] = true;
            $row = json_decode($log->new_data ?? $log->old_data, true);
            $title = in_array($log->table_name, ['role_permissions', 'approval_flows', 'number_formats'], true) ? "$line->kind ".lcfirst($line->name) : ($row['name'] ?? $line->name);
            $at = Carbon::parse($log->created_at)->timezone(config('app.timezone'));
            $out[] = [$title, ($line->after === 'Dibuat' ? 'Data baru' : $line->what).", $line->who", $at->isSameDay($today) ? $at->format('H.i') : ($at->isSameDay($today->copy()->subDay()) ? 'Kemarin' : $at->translatedFormat('j M')), $line->url];
        }

        return $out;
    }

    /** @return list<object> satu baris tampilan untuk tiap isian yang berubah */
    public function lines(object $log): array
    {
        $row = json_decode($log->new_data ?? $log->old_data, true);
        [$kind, $fields, $labels, $url, $code] = $this->describe($log->table_name, $row);
        $name = match ($log->table_name) {
            'role_permissions' => DB::table('roles')->where('id', $row['role_id'])->value('name'),
            'user_roles' => DB::table('users')->where('id', $row['user_id'])->value('name'),
            'approval_flows' => Modules::documents()[$row['doc_type']]->title ?? $row['doc_type'],
            'number_formats' => collect(Modules::documents())->first(fn ($d) => $d->config['prefix'] === $row['doc_type'])->title ?? $row['doc_type'],
            default => $row['number'] ?? $row[$code] ?? $row['name'] ?? '-',
        };
        $base = ['at' => $log->created_at, 'who' => $log->who ?? 'Sistem', 'kind' => $kind, 'name' => $name ?? '-', 'url' => $log->action === 'DELETE' ? null : $url];
        $changes = match (true) {
            $log->table_name === 'role_permissions' => [[$this->permission($row['permission_code']), $log->action === 'INSERT' ? 'Tidak' : 'Ya', $log->action === 'INSERT' ? 'Ya' : 'Tidak']],
            $log->table_name === 'user_roles' => [['Peran', $log->action === 'INSERT' ? '-' : $this->role($row), $log->action === 'INSERT' ? $this->role($row) : 'Dicabut']],
            $log->action === 'INSERT' => [[isset($row['doc_date']) ? 'Dokumen' : 'Data', '-', 'Dibuat']],
            $log->action === 'DELETE' => [[isset($row['doc_date']) ? 'Dokumen' : 'Data', 'Ada', 'Dihapus']],
            default => ChangeLog::changes($log, $fields, $labels) ?: [['Data', '-', 'Disimpan']],
        };

        return array_map(fn ($c) => (object) ($base + ['what' => $c[0], 'before' => $c[1], 'after' => $c[2]]), $changes);
    }

    /** @return array{0: string, 1: array, 2: array, 3: ?string, 4: string} jenis, isian, label status, alamat, dan kolom kodenya */
    private function describe(string $table, array $row): array
    {
        foreach (Modules::documents() as $type => $doc) {
            if ($doc->table === $table && (! $doc->isRecord || $type === $row['type'])) {
                return [$doc->title, $doc->known, $doc->labels, route('documents.show', [$type, $row['id']]), 'number'];
            }
        }
        foreach (Modules::masters() as $type => $master) {
            if ($master->table === $table && ! array_diff_assoc($master->where(), $row)) {
                return [$master->title, $master->known, [], route('masters.show', [$type, $row['id']]), $master->code];
            }
        }

        return [self::TABLES[$table] ?? $table, [], [], null, 'name'];
    }

    /** transaksi.create menjadi "Izin membuat transaksi". */
    private function permission(string $code): string
    {
        [$thing, $action] = explode('.', $code) + [1 => ''];
        $doc = collect(Modules::documents())->first(fn ($d) => $d->ability($action) === $code);
        $verb = ['view' => 'melihat', 'create' => 'membuat', 'approve' => 'menyetujui', 'void' => 'membatalkan'][$action] ?? 'mengatur';

        return "Izin $verb ".lcfirst($doc->title ?? Modules::all()[$thing]['title'] ?? str_replace('_', ' ', $thing));
    }

    private function role(array $row): string
    {
        return DB::table('roles')->where('id', $row['role_id'])->value('name') ?? '-';
    }

    /** @return array<string, string> pilihan saringan data */
    public function kinds(): array
    {
        $out = ['' => 'Semua data'];
        foreach (Modules::documents() as $type => $doc) {
            $out[$doc->isRecord ? "records:$type" : $doc->table] = $doc->title;
        }
        foreach (Modules::masters() as $type => $master) {
            $out[$master->isEntry ? "entries:$type" : $master->table] ??= $master->title;
        }

        return $out + self::TABLES;
    }

    /** @return list<string> */
    public function tables(): array
    {
        return array_values(array_unique([...array_map(fn ($d) => $d->table, array_values(Modules::documents())), ...array_map(fn ($m) => $m->table, array_values(Modules::masters())), ...array_keys(self::TABLES)]));
    }
}
