<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Matriks hak akses satu peran. Nama dan keterangan perannya diatur di data induk peran. */
class RoleController extends Controller
{
    private const GENERAL = [
        'master_data' => ['Data induk', ['view' => 'view', 'create' => 'manage']], 'stock' => ['Stok dan kartu stok', ['view' => 'view']], 'journals' => ['Laporan dan jurnal', ['view' => 'view', 'create' => 'create']],
        'books' => ['Tutup buku', ['approve' => 'close']], 'users' => ['Perusahaan, pengguna, dan alur', ['create' => 'manage']], 'audit_logs' => ['Riwayat perubahan', ['view' => 'view']],
    ];

    public function show(Request $request): View
    {
        Gate::authorize('users.manage');
        $roles = DB::table('roles')->where('is_active', true)->orderBy('id')->get();
        $role = $roles->firstWhere('id', $request->integer('peran')) ?? $roles->firstWhere('name', 'Admin pembelian') ?? $roles->first() ?? abort(404);
        $granted = DB::table('role_permissions')->where('role_id', $request->integer('salin') ?: $role->id)->pluck('permission_code')->all();

        return view('pages.settings.roles', compact('roles', 'role', 'granted') + [
            'groups' => $this->groups(),
            'users' => DB::table('user_roles')->where('role_id', $role->id)->distinct()->count('user_id'),
            // Membuat sekaligus menyetujui dokumen yang sama layak diperingatkan.
            'risky' => array_values(array_filter(Modules::documents(), fn ($d) => $d->flow === 'approval' && ! array_diff([$d->ability('create'), $d->ability('approve')], $granted))),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('users.manage');
        DB::table('roles')->find($id) ?? abort(404);
        $codes = $request->validate(['codes' => 'array', 'codes.*' => 'string|distinct|exists:permissions,code'])['codes'] ?? [];
        $own = DB::table('user_roles')->where(['role_id' => $id, 'user_id' => $request->user()->id])->exists();
        if ($own && ! in_array('users.manage', $codes, true)) {
            return back()->withErrors(['aturan' => 'Peran Anda sendiri harus tetap bisa mengelola pengguna, supaya tidak terkunci.']);
        }
        DB::transaction(function () use ($id, $codes) {
            DB::table('role_permissions')->where('role_id', $id)->whereNotIn('permission_code', $codes)->delete();
            DB::table('role_permissions')->insertOrIgnore(array_map(fn ($c) => ['role_id' => $id, 'permission_code' => $c], $codes));
        });

        return redirect()->route('roles', ['peran' => $id])->with('ok', 'Hak akses disimpan.');
    }

    /** @return array<string, array<string, array<string, string>>> kelompok => baris => aksi => kode hak akses */
    private function groups(): array
    {
        $out = [];
        foreach (Modules::all() as $slug => $module) {
            $rows = [];
            foreach (Modules::documents($slug) as $doc) {
                foreach (['view', 'create', 'approve', 'void'] as $action) {
                    $rows[$doc->title][$action] = $doc->ability($action);
                }
            }
            if ($rows || $slug === 'sdm') {
                $out[$module['title']] = $rows + ["Halaman dan data $module[title]" => ['view' => "$slug.view", 'create' => "$slug.create"]];
            }
        }
        foreach (self::GENERAL as $prefix => [$title, $actions]) {
            $out['Data induk dan pengaturan'][$title] = array_map(fn ($a) => "$prefix.$a", $actions);
        }

        return $out;
    }
}
