<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as Rule;
use Illuminate\View\View;

/** Lupa kata sandi dan undangan pengguna baru, keduanya memakai tautan yang sama. */
class PasswordController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        Password::sendResetLink($request->validate(['email' => 'required|email']));

        // Jawabannya selalu sama supaya orang lain tidak bisa menebak email mana yang terdaftar.
        return back()->with('ok', 'Kalau email itu terdaftar, tautannya sudah dikirim. Periksa kotak masuk Anda.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('pages.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Rule::min(10)->letters()->numbers()]], attributes: ['password' => 'kata sandi']);
        $status = Password::reset($data, fn (User $user, string $password) => $user->forceFill(['password' => $password, 'remember_token' => null, 'data' => ['sandi_diubah' => now()->toDateString()] + $user->data])->save());

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Kata sandi disimpan. Silakan masuk.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'Tautan ini sudah tidak berlaku. Minta tautan baru di halaman lupa kata sandi.']);
    }
}
