<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function users(): View
    {
        Gate::authorize('users.manage');

        return view('pages.settings.users', [
            'rows' => DB::table('user_roles as ur')->join('users as u', 'u.id', 'ur.user_id')->join('roles as r', 'r.id', 'ur.role_id')->leftJoin('branches as b', 'b.id', 'ur.branch_id')
                ->orderBy('u.name')->get(['u.id', 'u.name', 'u.email', 'u.is_active', 'r.name as role', 'b.name as branch']),
            'roles' => DB::table('roles')->orderBy('name')->pluck('name', 'id'),
            'branches' => DB::table('branches')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        Gate::authorize('users.manage');
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:150', 'password' => ['required', Password::min(10)->letters()->numbers()],
            'role_id' => 'bail|required|integer|exists:roles,id', 'branch_id' => 'bail|nullable|integer|exists:branches,id',
        ], attributes: ['name' => 'nama', 'password' => 'kata sandi', 'role_id' => 'peran', 'branch_id' => 'cabang']);
        if (User::whereRaw('lower(email) = ?', [mb_strtolower($data['email'])])->exists()) {
            return back()->withInput()->withErrors(['email' => 'Email ini sudah terdaftar.']);
        }
        DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'is_active' => true]);
            DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $data['role_id'], 'branch_id' => $data['branch_id'] ?? null]);
        });

        return back()->with('ok', 'Pengguna ditambahkan.');
    }

    public function toggleUser(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('users.manage');
        DB::table('user_roles')->where('user_id', $id)->exists() || abort(404); // hanya pengguna perusahaan ini
        if ($id === $request->user()->id) {
            return back()->withErrors(['aturan' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }
        $user = User::findOrFail($id);
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('ok', $user->is_active ? 'Pengguna diaktifkan.' : 'Pengguna dinonaktifkan.');
    }

    public function roles(Request $request): View
    {
        Gate::authorize('users.manage');
        $roles = DB::table('roles')->orderBy('name')->get();
        $role = $roles->firstWhere('id', $request->integer('peran')) ?? $roles->first();

        return view('pages.settings.roles', compact('roles', 'role') + [
            'codes' => DB::table('permissions')->orderBy('code')->pluck('code'),
            'granted' => $role ? DB::table('role_permissions')->where('role_id', $role->id)->pluck('permission_code')->all() : [],
        ]);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        Gate::authorize('users.manage');
        $data = $request->validate(['name' => 'required|string|max:100'], attributes: ['name' => 'nama peran']);
        $id = DB::table('roles')->insertGetId($data);

        return redirect()->route('roles', ['peran' => $id])->with('ok', 'Peran dibuat. Centang hak aksesnya.');
    }

    public function updateRole(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('users.manage');
        DB::table('roles')->find($id) ?? abort(404);
        $codes = $request->validate(['codes' => 'array', 'codes.*' => 'exists:permissions,code'])['codes'] ?? [];
        $own = DB::table('user_roles')->where(['role_id' => $id, 'user_id' => $request->user()->id])->exists();
        if ($own && ! in_array('users.manage', $codes, true)) {
            return back()->withErrors(['aturan' => 'Peran Anda sendiri harus tetap bisa mengelola pengguna, supaya tidak terkunci.']);
        }
        DB::transaction(function () use ($id, $codes) {
            DB::table('role_permissions')->where('role_id', $id)->whereNotIn('permission_code', $codes)->delete();
            DB::table('role_permissions')->insertOrIgnore(array_map(fn ($c) => ['role_id' => $id, 'permission_code' => $c], $codes));
        });

        return back()->with('ok', 'Hak akses disimpan.');
    }
}
