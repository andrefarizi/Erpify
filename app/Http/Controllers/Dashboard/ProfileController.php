<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\Notifications;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('pages.dashboard.profile', [
            'user' => $user,
            'role' => DB::table('user_roles as ur')->join('roles as r', 'r.id', 'ur.role_id')->where('ur.user_id', $user->id)->where(fn ($q) => $q->whereNull('ur.branch_id')->orWhere('ur.branch_id', session('branch_id')))->value('r.name'),
            'off' => $user->data['notifikasi_mati'] ?? [],
        ]);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['sekarang' => 'required|current_password', 'password' => ['required', 'confirmed', 'different:sekarang', Password::min(10)->letters()->numbers()]], attributes: ['sekarang' => 'kata sandi sekarang', 'password' => 'kata sandi baru']);
        $user = $request->user();
        $user->update(['password' => $data['password'], 'data' => ['sandi_diubah' => now()->toDateString()] + ($user->data ?? [])]);
        $request->session()->regenerate();

        return back()->with('ok', 'Kata sandi diubah.');
    }

    public function notifications(Request $request): RedirectResponse
    {
        $on = $request->validate(['aktif' => 'array', 'aktif.*' => 'string'])['aktif'] ?? [];
        $user = $request->user();
        $user->update(['data' => ['notifikasi_mati' => array_values(array_diff(array_keys(Notifications::KINDS), $on))] + ($user->data ?? [])]);

        return back()->with('ok', 'Pengaturan notifikasi disimpan.');
    }
}
