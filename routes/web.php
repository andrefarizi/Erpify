<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'auth.login')->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('tenant:choose')->group(function () {
        Route::get('/cabang', [AuthController::class, 'branches'])->name('branch');
        Route::post('/cabang', [AuthController::class, 'choose']);
    });

    Route::middleware('tenant')->group(function () {
        Route::get('/', HomeController::class)->name('home');

        Route::prefix('dokumen/{type}')->whereIn('type', array_keys(config('documents')))->whereNumber('id')->name('documents.')->controller(DocumentController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'show')->name('show');
            Route::get('/{id}/ubah', 'edit')->name('edit');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::post('/{id}/{action}', 'transition')->whereIn('action', ['ajukan', 'revisi', 'setujui', 'tolak', 'posting', 'batalkan'])->name('transition');
        });

        Route::prefix('data/{type}')->whereIn('type', array_keys(config('masters')))->whereNumber('id')->name('masters.')->controller(MasterController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}', 'edit')->name('edit');
            Route::put('/{id}', 'update')->name('update');
        });
        Route::post('/data/produk/{id}/satuan', [MasterController::class, 'addUnit'])->whereNumber('id')->name('products.unit');

        Route::get('/stok', [StockController::class, 'index'])->name('stock');
        Route::get('/stok/{id}', [StockController::class, 'card'])->whereNumber('id')->name('stock.card');
        Route::get('/umur-stok', [ReportController::class, 'stockAging'])->name('stock.aging');

        Route::get('/jurnal', [ReportController::class, 'journals'])->name('journals');
        Route::get('/jurnal/{id}', [ReportController::class, 'journal'])->whereNumber('id')->name('journals.show');
        Route::get('/neraca-saldo', [ReportController::class, 'trialBalance'])->name('trial-balance');
        Route::get('/pemeriksaan-data', [ReportController::class, 'integrity'])->name('integrity');
        Route::get('/riwayat', [ReportController::class, 'audit'])->name('audit');

        Route::controller(SettingController::class)->whereNumber('id')->group(function () {
            Route::get('/pengguna', 'users')->name('users');
            Route::post('/pengguna', 'storeUser');
            Route::post('/pengguna/{id}/status', 'toggleUser')->name('users.toggle');
            Route::get('/hak-akses', 'roles')->name('roles');
            Route::post('/hak-akses', 'storeRole');
            Route::put('/hak-akses/{id}', 'updateRole')->name('roles.update');
        });
    });
});
