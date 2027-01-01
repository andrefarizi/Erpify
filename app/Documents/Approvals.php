<?php

namespace App\Documents;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Persetujuan bertahap. Alurnya diatur di halaman Alur persetujuan dan disimpan di approval_flows.
 *
 * Satu langkah: role, min dan by (hanya berlaku bila amount atau diskon di atas min), hours (batas waktu),
 * escalate (peran yang ikut boleh memutuskan setelah lewat batas), delegate, dan not_self.
 * Jenis dokumen tanpa alur aktif cukup diputuskan siapa pun yang punya hak menyetujui.
 */
final class Approvals
{
    /** Peran khusus: siapa pun yang punya hak menyetujui jenis dokumen itu. */
    public const ANYONE = 'Atasan langsung';

    public function flow(string $type): ?object
    {
        $flow = DB::table('approval_flows')->where('doc_type', $type)->first();

        return $flow ? (object) ['active' => $flow->is_active, 'steps' => json_decode($flow->steps, true)] : null;
    }

    /** Membuat langkah untuk dokumen yang baru diajukan. False berarti tidak ada yang perlu menyetujui. */
    public function start(DocumentType $doc, int $id): bool
    {
        $this->clear($doc, $id);
        $flow = $this->flow($doc->type);
        if (! $flow?->active || ! $flow->steps) {
            return true;
        }
        $row = $this->facts($doc, $id);
        $steps = array_values(array_filter($flow->steps, fn ($s) => $this->applies($s, $row)));
        DB::table('approval_steps')->insert(array_map(fn ($s, $i) => [
            'table_name' => $doc->table, 'row_id' => $id, 'step' => $i + 1, 'role' => $s['role'], 'rule' => json_encode($s),
            'due_at' => $i === 0 ? now()->addHours($s['hours'] ?? 24) : null,
        ], $steps, array_keys($steps)));

        return $steps !== [];
    }

    /** Alasan pengguna ini tidak bisa memutuskan sekarang, atau null bila bisa. */
    public function problem(DocumentType $doc, object $row, User $user): ?string
    {
        $step = $this->pending($doc, $row->id)->first();
        $rule = $step ? json_decode($step->rule, true) : [];
        if (($rule['not_self'] ?? true) && $row->created_by === $user->id) {
            return 'Dokumen buatan sendiri harus diputuskan oleh orang lain.';
        }
        if (! $step || $step->role === self::ANYONE) {
            return null;
        }
        $roles = self::rolesOf($user->id);
        $late = $step->due_at && now()->isAfter($step->due_at) && in_array($rule['escalate'] ?? '', $roles, true);

        return in_array($step->role, $roles, true) || $late || (($rule['delegate'] ?? false) && $this->onLeave($step->role))
            ? null : "Dokumen ini sedang menunggu keputusan $step->role.";
    }

    /** Mencatat persetujuan. Mengembalikan peran berikutnya, atau null bila semua langkah selesai. */
    public function approve(DocumentType $doc, int $id): ?string
    {
        $steps = $this->pending($doc, $id);
        if ($steps->isEmpty()) {
            return null;
        }
        DB::table('approval_steps')->where('id', $steps->shift()->id)->update(['decided_by' => auth()->id(), 'decided_at' => now()]);
        if ($next = $steps->first()) {
            DB::table('approval_steps')->where('id', $next->id)->update(['due_at' => now()->addHours(json_decode($next->rule, true)['hours'] ?? 24)]);
        }

        return $next?->role;
    }

    public function clear(DocumentType $doc, int $id): void
    {
        DB::table('approval_steps')->where(['table_name' => $doc->table, 'row_id' => $id])->delete();
    }

    /**
     * Isi panel Persetujuan: yang sudah terjadi, yang ditunggu, dan langkah yang tidak berlaku untuk nilai ini.
     *
     * @return list<object{name: string, text: string, tone: string, icon: string}>
     */
    public function panel(DocumentType $doc, object $row): array
    {
        $entry = fn (string $name, string $text, string $tone, string $icon) => (object) compact('name', 'text', 'tone', 'icon');
        $out = ChangeLog::steps($doc, $row->id);
        $steps = DB::table('approval_steps as s')->leftJoin('users as u', 'u.id', 's.decided_by')->where(['s.table_name' => $doc->table, 's.row_id' => $row->id])->orderBy('s.step')->get(['s.*', 'u.name']);
        $done = $steps->whereNotNull('decided_at')->when($row->status !== 'submitted', fn ($c) => $c->slice(0, -1)); // keputusan terakhir sudah ada di riwayat status
        array_splice($out, 1, 0, $done->map(fn ($s) => $entry($s->name, 'Menyetujui, '.tanggal($s->decided_at, 'j M H.i'), 'hijau', 'check'))->all());

        if ($row->status === 'draft') {
            $out[] = $entry($row->author, 'Belum diajukan', 'abu', 'minus');
        } elseif ($row->status === 'submitted') {
            $waiting = $steps->whereNull('decided_at')->values();
            foreach ($waiting as $i => $s) {
                $out[] = $entry($this->holder($s->role), ($s->role === self::ANYONE ? '' : "$s->role, ").($i ? 'setelah langkah sebelumnya' : 'menunggu keputusan'), $i ? 'abu' : 'kuning', $i ? 'minus' : 'clock');
            }
            if ($waiting->isEmpty()) {
                $out[] = $entry('Penyetuju', 'Menunggu keputusan', 'kuning', 'clock');
            }
        }
        $flow = $this->flow($doc->type);
        foreach ($flow?->active && ! in_array($row->status, ['rejected', 'void'], true) ? $flow->steps : [] as $s) {
            if (! $this->applies($s, $row)) {
                $out[] = $entry($this->holder($s['role']), "{$s['role']}, hanya ".self::limit($s), 'abu', 'minus');
            }
        }

        return $out;
    }

    /** "Manajer pembelian, lalu direktur di atas Rp50 juta" */
    public static function describe(array $steps): string
    {
        return implode(', lalu ', array_map(fn ($s, $i) => ($i ? lcfirst($s['role']) : $s['role']).(($s['min'] ?? 0) ? ($i ? ' ' : ', ').self::limit($s) : ''), $steps, array_keys($steps))) ?: 'Belum diatur';
    }

    public static function limit(array $step): string
    {
        return 'di atas '.(($step['by'] ?? 'amount') === 'diskon' ? angka($step['min']).'%' : singkat($step['min']));
    }

    /** @return list<string> peran pengguna di cabang ini */
    public static function rolesOf(int $user): array
    {
        return DB::table('user_roles as u')->join('roles as r', 'r.id', 'u.role_id')->where('u.user_id', $user)
            ->where(fn ($q) => $q->whereNull('u.branch_id')->orWhere('u.branch_id', session('branch_id')))->pluck('r.name')->all();
    }

    private function applies(array $step, object $row): bool
    {
        $value = ($step['by'] ?? 'amount') === 'diskon' ? json_decode($row->data, true)['diskon'] ?? 0 : $row->amount ?? 0;

        return ! ($step['min'] ?? 0) || (float) $value > (float) $step['min'];
    }

    private function facts(DocumentType $doc, int $id): object
    {
        return DB::table("$doc->table as d")->where('d.id', $id)->selectRaw("d.id, d.data, {$doc->sqlTotal()} as amount")->first();
    }

    private function pending(DocumentType $doc, int $id): Collection
    {
        return DB::table('approval_steps')->where(['table_name' => $doc->table, 'row_id' => $id])->whereNull('decided_at')->orderBy('step')->get();
    }

    private function holder(string $role): string
    {
        return DB::table('user_roles as ur')->join('roles as r', 'r.id', 'ur.role_id')->join('users as u', 'u.id', 'ur.user_id')->where(['r.name' => $role, 'u.is_active' => true])
            ->where(fn ($q) => $q->whereNull('ur.branch_id')->orWhere('ur.branch_id', session('branch_id')))->orderBy('u.id')->value('u.name') ?? $role;
    }

    /** Semua pemegang peran ini sedang cuti hari ini. */
    private function onLeave(string $role): bool
    {
        $names = DB::table('user_roles as ur')->join('roles as r', 'r.id', 'ur.role_id')->join('users as u', 'u.id', 'ur.user_id')->where(['r.name' => $role, 'u.is_active' => true])->pluck('u.name');
        $away = DB::table('records')->where('type', 'cuti')->whereIn('status', ['approved', 'posted'])->whereIn('data->karyawan', $names)
            ->where('data->mulai', '<=', today()->toDateString())->where('data->sampai', '>=', today()->toDateString())->distinct()->count(DB::raw("data->>'karyawan'"));

        return $names->isNotEmpty() && $away >= $names->count();
    }
}
