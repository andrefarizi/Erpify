<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Kode hak akses sama dengan isi tabel permissions, misalnya purchase_orders.approve.
        Gate::before(fn (User $user, string $code) => in_array($code, $user->permissionsIn((int) session('branch_id')), true));
    }
}
