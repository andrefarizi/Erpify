<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Cashier\CashierController;
use App\Http\Controllers\Dashboard\ApprovalController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\ModuleController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\Dashboard\SearchController;
use App\Http\Controllers\Documents\AttachmentController;
use App\Http\Controllers\Documents\DocumentController;
use App\Http\Controllers\Finance\BillController;
use App\Http\Controllers\Finance\CashController;
use App\Http\Controllers\Finance\ClosingController;
use App\Http\Controllers\Finance\JournalController;
use App\Http\Controllers\Finance\ReconciliationController;
use App\Http\Controllers\Masters\ImportController;
use App\Http\Controllers\Masters\MasterController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Settings\AuditController;
use App\Http\Controllers\Settings\CompanyController;
use App\Http\Controllers\Settings\FlowController;
use App\Http\Controllers\Settings\NumberController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Stock\StockController;
use App\Support\Modules;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]{1,18}');

// Sebelum masuk
Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'pages.auth.login')->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::view('/lupa-kata-sandi', 'pages.auth.forgot')->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordController::class, 'send'])->middleware('throttle:5,1');
    Route::get('/kata-sandi/{token}', [PasswordController::class, 'edit'])->name('password.reset');
    Route::post('/kata-sandi', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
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
    Route::get('/notifikasi', NotificationController::class)->name('notifications');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'password'])->middleware('throttle:5,1')->name('profile.password');
    Route::put('/profil/notifikasi', [ProfileController::class, 'notifications'])->name('profile.notifications');
    Route::get('/modul', [ModuleController::class, 'index'])->name('modules');
    Route::get('/modul/{module}', [ModuleController::class, 'show'])->whereIn('module', array_keys(Modules::all()))->name('modules.show');

    // Dokumen semua modul
    Route::prefix('dokumen/{type}')->whereIn('type', array_keys(Modules::documents()))->name('documents.')->controller(DocumentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buat', 'create')->name('create');
        Route::get('/unduh', 'export')->name('export');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->name('show');
        Route::get('/{id}/cetak', 'print')->name('print');
        Route::get('/{id}/ubah', 'edit')->name('edit');
        Route::post('/{id}/lampiran', [AttachmentController::class, 'store'])->name('files.store');
        Route::get('/{id}/lampiran/{file}', [AttachmentController::class, 'show'])->name('files.show')->whereNumber('file');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
        Route::post('/{id}/{action}', 'transition')->whereIn('action', ['ajukan', 'revisi', 'setujui', 'tolak', 'posting', 'selesaikan', 'batalkan'])->name('transition');
    });

    // Data induk semua modul
    Route::prefix('data/{type}')->whereIn('type', array_keys(Modules::masters()))->name('masters.')->controller(MasterController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/impor', [ImportController::class, 'create'])->name('import');
        Route::get('/impor/contoh', [ImportController::class, 'template'])->name('import.template');
        Route::post('/impor', [ImportController::class, 'check'])->name('import.check');
        Route::get('/impor/dilewati', [ImportController::class, 'skipped'])->name('import.skipped');
        Route::post('/impor/simpan', [ImportController::class, 'store'])->name('import.store');
        Route::get('/{id}', 'show')->name('show');
        Route::get('/{id}/ubah', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::post('/{id}/status', 'toggle')->name('toggle');
    });

    // Gudang
    Route::get('/stok', [StockController::class, 'index'])->name('stock');
    Route::get('/stok/{id}', [StockController::class, 'card'])->name('stock.card');

    // Kasir
    Route::get('/kasir', [CashierController::class, 'show'])->name('cashier');
    Route::post('/kasir', [CashierController::class, 'store']);

    // Keuangan
    Route::get('/{kind}', [BillController::class, 'index'])->whereIn('kind', ['hutang', 'piutang'])->name('bills');
    Route::get('/{kind}/unduh', [BillController::class, 'export'])->whereIn('kind', ['hutang', 'piutang'])->name('bills.export');
    Route::post('/hutang/bayar', [BillController::class, 'pay'])->name('bills.pay');
    Route::post('/piutang/ingatkan', [BillController::class, 'remind'])->middleware('throttle:5,1')->name('bills.remind');
    Route::get('/kas-bank', [CashController::class, 'index'])->name('cash');
    Route::post('/kas-bank/pindah', [CashController::class, 'transfer'])->name('cash.transfer');
    Route::get('/rekonsiliasi', [ReconciliationController::class, 'show'])->name('reconciliation');
    Route::prefix('rekonsiliasi/{id}')->name('reconciliation.')->controller(ReconciliationController::class)->group(function () {
        Route::post('/unggah', 'upload')->name('upload');
        Route::post('/selesai', 'finish')->name('finish');
        Route::post('/{mutation}/catat', 'book')->whereNumber('mutation')->name('book');
        Route::post('/{mutation}/pasangkan', 'pair')->whereNumber('mutation')->name('pair');
    });
    Route::get('/jurnal', [JournalController::class, 'index'])->name('journals');
    Route::get('/jurnal/{id}', [JournalController::class, 'show'])->name('journals.show');
    Route::get('/pemeriksaan-data', [ReportController::class, 'integrity'])->name('integrity');

    // Laporan
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
    Route::get('/laporan/tutup-buku', [ClosingController::class, 'show'])->name('closing');
    Route::post('/laporan/tutup-buku', [ClosingController::class, 'close']);
    Route::post('/laporan/tutup-buku/penyusutan', [ClosingController::class, 'depreciate'])->name('closing.depreciate');
    Route::get('/laporan/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/laporan/{report}/unduh', [ReportController::class, 'export'])->name('reports.export');

    // Pengaturan
    Route::get('/perusahaan', [CompanyController::class, 'show'])->name('company');
    Route::put('/perusahaan', [CompanyController::class, 'update']);
    Route::get('/perusahaan/logo', [CompanyController::class, 'logo'])->name('company.logo');
    Route::get('/hak-akses', [RoleController::class, 'show'])->name('roles');
    Route::put('/hak-akses/{id}', [RoleController::class, 'update'])->name('roles.update');
    Route::get('/nomor-dokumen', [NumberController::class, 'show'])->name('numbers');
    Route::put('/nomor-dokumen', [NumberController::class, 'update']);
    Route::get('/riwayat', [AuditController::class, 'index'])->name('audit');
    Route::get('/riwayat/unduh', [AuditController::class, 'export'])->name('audit.export');
    Route::get('/alur-persetujuan', [FlowController::class, 'index'])->name('flows');
    Route::prefix('alur-persetujuan/{type}')->whereIn('type', array_keys(array_filter(Modules::documents(), fn ($d) => $d->flow === 'approval')))->name('flows.')->controller(FlowController::class)->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::post('/status', 'toggle')->name('toggle');
    });
});
