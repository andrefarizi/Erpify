<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Cashier\CashierController;
use App\Http\Controllers\Dashboard\ApprovalController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\ModuleController;
use App\Http\Controllers\Dashboard\SearchController;
use App\Http\Controllers\Documents\DocumentController;
use App\Http\Controllers\Masters\MasterController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Settings\SettingController;
use App\Http\Controllers\Stock\StockController;
use App\Support\Modules;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]{1,18}');

// Sebelum masuk
Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'pages.auth.login')->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Sudah masuk, belum memilih cabang
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('tenant:choose')->group(function () {
        Route::get('/cabang', [AuthController::class, 'branches'])->name('branch');
        Route::post('/cabang', [AuthController::class, 'choose']);
    });
});

// Semua halaman kerja, terkunci ke satu cabang
Route::middleware(['auth', 'tenant'])->group(function () {
    // Beranda
    Route::get('/', HomeController::class)->name('home');
    Route::get('/persetujuan', ApprovalController::class)->name('approvals');
    Route::get('/cari', SearchController::class)->name('search');
    Route::get('/modul', [ModuleController::class, 'index'])->name('modules');
    Route::get('/modul/{module}', [ModuleController::class, 'show'])->whereIn('module', array_keys(Modules::all()))->name('modules.show');

    // Dokumen semua modul
    Route::prefix('dokumen/{type}')->whereIn('type', array_keys(Modules::documents()))->name('documents.')->controller(DocumentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buat', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->name('show');
        Route::get('/{id}/ubah', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
        Route::post('/{id}/{action}', 'transition')->whereIn('action', ['ajukan', 'revisi', 'setujui', 'tolak', 'posting', 'selesaikan', 'batalkan'])->name('transition');
    });

    // Data induk semua modul
    Route::prefix('data/{type}')->whereIn('type', array_keys(Modules::masters()))->name('masters.')->controller(MasterController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
    });
    Route::post('/data/produk/{id}/satuan', [MasterController::class, 'addUnit'])->name('products.unit');

    // Gudang
    Route::get('/stok', [StockController::class, 'index'])->name('stock');
    Route::get('/stok/{id}', [StockController::class, 'card'])->name('stock.card');
    Route::get('/umur-stok', [ReportController::class, 'stockAging'])->name('stock.aging');

    // Kasir
    Route::get('/kasir', [CashierController::class, 'show'])->name('cashier');
    Route::post('/kasir', [CashierController::class, 'store']);

    // Keuangan
    Route::get('/jurnal', [ReportController::class, 'journals'])->name('journals');
    Route::get('/jurnal/{id}', [ReportController::class, 'journal'])->name('journals.show');
    Route::get('/neraca-saldo', [ReportController::class, 'trialBalance'])->name('trial-balance');
    Route::get('/pemeriksaan-data', [ReportController::class, 'integrity'])->name('integrity');

    // Pengaturan
    Route::get('/riwayat', [ReportController::class, 'audit'])->name('audit');
    Route::controller(SettingController::class)->group(function () {
        Route::get('/pengguna', 'users')->name('users');
        Route::post('/pengguna', 'storeUser');
        Route::post('/pengguna/{id}/status', 'toggleUser')->name('users.toggle');
        Route::get('/hak-akses', 'roles')->name('roles');
        Route::post('/hak-akses', 'storeRole');
        Route::put('/hak-akses/{id}', 'updateRole')->name('roles.update');
    });
});
