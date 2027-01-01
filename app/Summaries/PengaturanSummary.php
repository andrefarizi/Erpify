<?php

namespace App\Summaries;

use App\Documents\AuditTrail;
use Illuminate\Support\Facades\DB;

class PengaturanSummary extends Summary
{
    public string $title = 'Ringkasan pengaturan';

    public string $about = 'Perusahaan, pengguna, dan aturan kerja';

    public function tiles(): array
    {
        $users = DB::table('users as u')->whereExists(fn ($q) => $q->from('user_roles as r')->whereColumn('r.user_id', 'u.id'))
            ->selectRaw("count(*) as n, count(*) filter (where is_active and last_login_at > now() - interval '60 days') as active, count(*) filter (where last_login_at is null) as fresh, count(*) filter (where last_login_at < now() - interval '60 days') as idle")->first();

        return [
            $this->rows('Perubahan terakhir', app(AuditTrail::class)->recent(['role_permissions', 'roles', 'approval_flows', 'users', 'number_formats', 'branches', 'companies'], 4)),
            $this->stat('Pengguna', $users->n, "$users->active aktif", route('masters.index', 'pengguna')),
            $this->stat('Peran', DB::table('roles')->count(), DB::table('branches')->count().' cabang', url('hak-akses')),
            $this->steps('Keamanan', ['Masuk 60 hari terakhir' => "$users->active dari $users->n", 'Belum pernah masuk' => $users->fresh, 'Lama tidak masuk' => $users->idle]),
            $this->action('Perusahaan', 'building-bank', route('company'), 'Profil dan cabang'),
            $this->action('Hak akses', 'lock', route('roles'), 'Siapa boleh apa'),
            $this->action('Alur persetujuan', 'check', route('flows'), DB::table('approval_flows')->where('is_active', true)->count().' alur aktif'),
            $this->action('Pajak', 'receipt-2', route('masters.index', 'pajak'), DB::table('entries')->where(['type' => 'pajak', 'is_active' => true])->count().' tarif'),
        ];
    }
}
