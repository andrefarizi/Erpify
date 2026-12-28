<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Mengunci semua query ke perusahaan yang sedang dibuka (lihat Row Level Security di erp.sql). */
class SetTenant
{
    public static function use(int|string $company, int $user): void
    {
        DB::select("select set_config('app.company_id', ?, false), set_config('app.user_id', ?, false)", [$company, $user]);
    }

    public function handle(Request $request, Closure $next, string $mode = 'branch'): Response
    {
        $request->query->replace(array_filter($request->query(), is_scalar(...))); // ?q[]=1 dianggap tidak diisi
        $user = $request->user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin.']);
        }

        self::use($mode === 'branch' ? (string) session('company_id') : '', $user->id);
        if ($mode !== 'branch') {
            return $next($request);
        }

        // Dicek di setiap permintaan supaya pencabutan akses langsung berlaku.
        $branch = (int) session('branch_id');
        if (! $branch || ! $user->permissionsIn($branch)) {
            $request->session()->forget(['company_id', 'branch_id']);

            return redirect()->route('branch');
        }

        return $next($request);
    }
}
