<?php

use App\Http\Middleware\SetTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['tenant' => SetTenant::class]);
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Aturan bisnis dijaga database. Pesannya diteruskan ke pengguna, bukan menjadi halaman galat.
        $exceptions->render(function (PDOException $e) {
            $message = match ((string) $e->getCode()) {
                'P0001' => preg_match('/ERROR:\s+(.+)/', $e->getMessage(), $m) ? $m[1] : null,
                '23505' => 'Data dengan kode atau nama ini sudah ada.',
                '23503' => 'Data ini masih dipakai atau pasangannya tidak ditemukan.',
                '23514', '22003' => 'Ada nilai yang tidak diizinkan. Periksa jumlah, harga, dan tanggal.',
                default => null,
            };

            return $message ? back()->withInput()->withErrors(['aturan' => $message]) : null;
        });
        $exceptions->dontReportWhen(fn (Throwable $e) => $e instanceof PDOException && in_array((string) $e->getCode(), ['P0001', '23505', '23503', '23514', '22003'], true));
    })->create();
