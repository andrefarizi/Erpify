<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyController extends Controller
{
    public const FIELDS = ['bidang_usaha', 'alamat', 'telepon', 'email', 'awal_tahun', 'zona'];

    public function show(Request $request): View
    {
        Gate::authorize('users.manage');
        $company = DB::table('companies')->find(session('company_id'));

        return view('pages.settings.company', [
            'company' => $company, 'data' => json_decode($company->data, true), 'branches' => DB::table('branches')->count(), 'tab' => $request->query('tab') === 'langganan' ? 'langganan' : 'profil',
            'usage' => ['Pengguna' => DB::table('user_roles')->distinct()->count('user_id'), 'Cabang' => DB::table('branches')->count(), 'Produk' => DB::table('products')->count(), 'Dokumen' => DB::table('document_sequences')->sum('last_number')],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('users.manage');
        $data = $request->validate([
            'name' => 'required|string|max:150', 'npwp' => 'nullable|string|max:30', 'bidang_usaha' => 'nullable|string|max:100', 'alamat' => 'nullable|string|max:200', 'telepon' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150', 'awal_tahun' => 'nullable|string|max:20', 'zona' => 'nullable|string|max:40', 'logo' => 'nullable|file|mimes:png,svg|max:1024',
        ], ['logo.*' => 'Logo harus PNG atau SVG, paling besar 1 MB.'], ['name' => 'nama perusahaan', 'npwp' => 'NPWP', 'bidang_usaha' => 'bidang usaha']);
        $company = DB::table('companies')->find(session('company_id'));
        $values = array_intersect_key($data, array_flip(self::FIELDS)) + json_decode($company->data, true);
        if ($file = $request->file('logo')) {
            $values['logo'] = $file->store("logo/$company->id");
        }
        DB::table('companies')->where('id', $company->id)->update(['name' => $data['name'], 'npwp' => $data['npwp'] ?? null, 'data' => json_encode($values, JSON_UNESCAPED_UNICODE)]);
        session(['company' => $data['name']]);

        return back()->with('ok', 'Data perusahaan disimpan.');
    }

    public function logo(): StreamedResponse
    {
        $path = json_decode(DB::table('companies')->where('id', session('company_id'))->value('data'), true)['logo'] ?? abort(404);

        // Berkas SVG bisa berisi skrip, jadi browser dilarang menjalankan apa pun di dalamnya.
        return Storage::response($path, headers: ['Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox", 'X-Content-Type-Options' => 'nosniff']);
    }
}
