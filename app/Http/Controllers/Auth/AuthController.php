<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use App\Http\Middleware\SetTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string'], attributes: ['password' => 'kata sandi']);
        $email = fn ($q) => $q->whereRaw('lower(email) = ?', [mb_strtolower($data['email'])]);
        if (! Auth::attempt(['password' => $data['password'], 'is_active' => true, $email], $request->boolean('remember'))) {
            return back()->onlyInput('email')->withErrors(['email' => 'Email atau kata sandi salah.']);
        }
        $request->session()->regenerate();
        DB::table('users')->where('id', Auth::id())->update(['last_login_at' => now()]);

        return redirect()->route('branch');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function branches(Request $request): View|RedirectResponse
    {
        $branches = $this->available($request->user()->id);
        if ($branches->count() === 1 && ! session('branch_id')) {
            return $this->enter($branches->first());
        }

        $company = (int) $request->query('perusahaan', session('company_id') ?? $branches->first()?->company_id);

        return view('pages.auth.branch', compact('branches', 'company'));
    }

    public function choose(Request $request): RedirectResponse
    {
        return $this->enter($this->available($request->user()->id)->firstWhere('id', $request->integer('branch_id')) ?? abort(403));
    }

    private function enter(object $branch): RedirectResponse
    {
        session(['company_id' => $branch->company_id, 'branch_id' => $branch->id, 'company' => $branch->company, 'branch' => $branch->name]);

        return redirect()->route('home');
    }

    /** Cabang yang boleh dibuka. Dibaca per perusahaan karena data cabang dikunci per perusahaan. */
    private function available(int $user): Collection
    {
        $companies = DB::table('companies')->orderBy('name')->get(['id', 'name']);

        return $companies->flatMap(function ($company) use ($user) {
            SetTenant::use($company->id, $user);

            return DB::table('branches as b')->where('b.company_id', $company->id)->where('b.is_active', true)->orderBy('b.id')
                ->whereExists(fn ($q) => $q->from('user_roles as u')->where('u.user_id', $user)->whereColumn('u.company_id', 'b.company_id')
                    ->where(fn ($w) => $w->whereNull('u.branch_id')->orWhereColumn('u.branch_id', 'b.id')))
                ->selectRaw("b.id, b.company_id, b.name, ? as company, (select string_agg(distinct r.name, ', ') from user_roles u join roles r on r.id = u.role_id where u.user_id = ? and (u.branch_id is null or u.branch_id = b.id)) as role", [$company->name, $user])->get();
        });
    }
}
