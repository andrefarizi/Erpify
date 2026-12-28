<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    const UPDATED_AT = null;

    private array $permissions = [];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    /** Hak akses di satu cabang. Peran tanpa cabang berlaku di semua cabang. */
    public function permissionsIn(int $branch): array
    {
        return $this->permissions[$branch] ??= DB::table('user_roles as u')
            ->join('role_permissions as p', 'p.role_id', 'u.role_id')
            ->where('u.user_id', $this->id)
            ->where(fn ($q) => $q->whereNull('u.branch_id')->orWhere('u.branch_id', $branch))
            ->distinct()->pluck('p.permission_code')->all();
    }
}
