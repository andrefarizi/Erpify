<?php

namespace App\Http\Controllers\Settings;

use App\Documents\AuditTrail;
use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Riwayat perubahan semua data di perusahaan ini. */
class AuditController extends Controller
{
    private const DAYS = [7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '90 hari terakhir', 365 => 'Setahun terakhir'];

    public function __construct(private readonly AuditTrail $trail) {}

    public function index(Request $request): View
    {
        Gate::authorize('audit_logs.view');
        $rows = $this->query($request)->orderByDesc('a.id')->paginate(8)->withQueryString();
        $rows->setCollection($rows->getCollection()->flatMap($this->trail->lines(...)));

        return view('pages.settings.audit', [
            'rows' => $rows, 'days' => self::DAYS,
            'users' => DB::table('users as u')->whereExists(fn ($q) => $q->from('user_roles as r')->whereColumn('r.user_id', 'u.id'))->orderBy('name')->pluck('name', 'id')->all(),
            'kinds' => $this->trail->kinds(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('audit_logs.view');

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ['Waktu', 'Pelaku', 'Data', 'Nomor atau nama', 'Yang berubah', 'Sebelum', 'Sesudah'], ';', '"', '');
            foreach ($this->query($request)->orderByDesc('a.id')->limit(20000)->lazy(500) as $log) {
                foreach ($this->trail->lines($log) as $l) {
                    fputcsv($out, array_map(fn ($v) => preg_replace('/^[=+@]/', "'$0", (string) $v), [tanggal($l->at, 'Y-m-d H:i'), $l->who, $l->kind, $l->name, $l->what, $l->before, $l->after]), ';', '"', '');
                }
            }
            fclose($out);
        }, 'Riwayat perubahan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request): Builder
    {
        $days = $request->integer('hari', 7);
        $kind = (string) $request->query('data');
        [$table, $type] = explode(':', $kind, 2) + [1 => null];

        return DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', 'a.user_id')->whereIn('a.table_name', $this->trail->tables())
            ->where('a.created_at', '>=', now()->subDays(isset(self::DAYS[$days]) ? $days : 7)->startOfDay())
            ->when(in_array($table, $this->trail->tables(), true), fn ($q) => $q->where('a.table_name', $table)->when($type, fn ($w) => $w->whereRaw("coalesce(a.new_data, a.old_data)->>'type' = ?", [$type])))
            ->when($request->integer('pengguna'), fn ($q, $id) => $q->where('a.user_id', $id))
            ->when($request->string('q')->trim()->value(), function ($q, $text) {
                $like = '%'.addcslashes($text, '%_\\').'%';
                $q->where(fn ($w) => $w->where('u.name', 'ilike', $like)->orWhereRaw("coalesce(a.new_data, a.old_data)->>'number' ilike ?", [$like])->orWhereRaw("coalesce(a.new_data, a.old_data)->>'name' ilike ?", [$like]));
            })->select('a.*', 'u.name as who');
    }
}
