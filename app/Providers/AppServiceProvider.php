<?php

namespace App\Providers;

use App\Finance\Ledger;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Ledger::class, fn () => Ledger::here());
    }

    public function boot(): void
    {
        // Kode hak akses sama dengan isi tabel permissions, misalnya purchase_orders.approve.
        Gate::before(fn (User $user, string $code) => in_array($code, $user->permissionsIn((int) session('branch_id')), true));

        // Singkatan bawaan Carbon untuk Agustus adalah Agt.
        Carbon::getTranslator()->setTranslations(['months_short' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']]);

        ResetPassword::toMailUsing(fn (User $user, string $token) => (new MailMessage)->subject('Atur kata sandi '.config('app.name'))->greeting("Halo, $user->name")
            ->line('Kami menerima permintaan untuk mengatur kata sandi akun Anda.')
            ->action('Atur kata sandi', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('Tautan ini berlaku 30 menit. Abaikan email ini kalau bukan Anda yang memintanya.')->salutation(config('app.name')));
    }
}
