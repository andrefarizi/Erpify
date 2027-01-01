<?php

namespace App\Http\Controllers\Settings;

use App\Documents\Approvals;
use App\Documents\DocumentType;
use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FlowController extends Controller
{
    public const HOURS = [8 => '8 jam', 24 => '1 hari kerja', 48 => '2 hari kerja', 72 => '3 hari kerja'];

    public function index(): View
    {
        Gate::authorize('users.manage');
        $docs = Modules::documents();
        $flows = DB::table('approval_flows')->orderBy('id')->get()->filter(fn ($f) => isset($docs[$f->doc_type]))
            ->map(fn ($f) => (object) ['type' => $f->doc_type, 'title' => $docs[$f->doc_type]->title, 'active' => $f->is_active, 'text' => Approvals::describe(json_decode($f->steps, true)), 'average' => $this->average($docs[$f->doc_type])]);
        $free = array_map(fn ($d) => $d->title, array_diff_key(array_filter($docs, fn ($d) => $d->flow === 'approval'), array_flip($flows->pluck('type')->all())));

        return view('pages.settings.flows', compact('flows', 'free'));
    }

    public function edit(Request $request, string $type): View
    {
        Gate::authorize('users.manage');
        $doc = Modules::documents()[$type];
        $flow = DB::table('approval_flows')->where('doc_type', $type)->first();

        return view('pages.settings.flow', ['doc' => $doc, 'steps' => json_decode($flow->steps ?? '[]', true), 'roles' => [Approvals::ANYONE, ...DB::table('roles')->where('is_active', true)->orderBy('name')->pluck('name')], 'hasDiscount' => isset($doc->known['diskon'])]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        Gate::authorize('users.manage');
        $roles = [Approvals::ANYONE, ...DB::table('roles')->pluck('name')];
        $steps = json_decode($request->string('steps')->value(), true);
        $steps = validator(['steps' => $steps], [
            'steps' => 'present|array|max:6', 'steps.*.role' => ['required', Rule::in($roles)], 'steps.*.min' => 'required|numeric|min:0|max:99999999999', 'steps.*.by' => 'required|in:amount,diskon',
            'steps.*.hours' => ['required', Rule::in(array_keys(self::HOURS))], 'steps.*.escalate' => ['nullable', Rule::in($roles)], 'steps.*.delegate' => 'required|boolean', 'steps.*.not_self' => 'required|boolean',
        ])->validate()['steps'] ?? [];
        DB::table('approval_flows')->upsert([['doc_type' => $type, 'company_id' => session('company_id'), 'is_active' => $steps !== [], 'steps' => json_encode(array_values($steps))]], ['company_id', 'doc_type'], ['is_active', 'steps']);

        return redirect()->route('flows')->with('ok', 'Alur '.Modules::documents()[$type]->one.' disimpan. Berlaku untuk dokumen yang diajukan mulai sekarang.');
    }

    public function toggle(string $type): RedirectResponse
    {
        Gate::authorize('users.manage');
        $flow = DB::table('approval_flows')->where('doc_type', $type)->first() ?? abort(404);
        if (! $flow->is_active && $flow->steps === '[]') {
            return redirect()->route('flows.edit', $type)->withErrors(['aturan' => 'Tambahkan satu langkah persetujuan dulu, lalu simpan alurnya.']);
        }
        DB::table('approval_flows')->where('id', $flow->id)->update(['is_active' => ! $flow->is_active]);

        return back()->with('ok', $flow->is_active ? 'Alur dimatikan. Dokumennya cukup disetujui siapa pun yang punya hak menyetujui.' : 'Alur diaktifkan.');
    }

    /** Lama rata-rata dari diajukan sampai diputuskan, tiga bulan terakhir. */
    private function average(DocumentType $doc): string
    {
        $seconds = DB::scalar("select avg(extract(epoch from d.created_at - s.created_at)) from audit_logs d cross join lateral (select created_at from audit_logs s where s.table_name = d.table_name and s.row_id = d.row_id and s.id < d.id and s.new_data->>'status' = 'submitted' and s.old_data->>'status' = 'draft' order by s.id desc limit 1) s where d.table_name = ? and d.action = 'UPDATE' and d.old_data->>'status' = 'submitted' and d.new_data->>'status' in ('approved', 'rejected') and d.created_at > now() - interval '3 months'".($doc->isRecord ? " and d.new_data->>'type' = ?" : ''), $doc->isRecord ? [$doc->table, $doc->type] : [$doc->table]);
        $hours = $seconds / 3600;

        return match (true) {
            $seconds === null => '-',
            $hours < 1 => max(1, round($seconds / 60)).' menit',
            $hours < 24 => round($hours).' jam',
            default => round($hours / 24).' hari',
        };
    }
}
