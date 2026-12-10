<?php

use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\InventoryCategoryController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SeatController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShowtimeController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\TicketingController;
use App\Http\Controllers\TicketSaleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// =========================================================
// HALAMAN PUBLIK - tanpa login (daftar film + cek tiket)
// =========================================================
Route::get('/', [GuestController::class, 'home'])->name('guest.home');
Route::get('/film/{movie}', [GuestController::class, 'movie'])->name('guest.movie');
Route::get('/cek-tiket', [GuestController::class, 'index'])->name('guest.index');
Route::get('/poster/{id}', [GuestController::class, 'poster'])->whereNumber('id')->name('guest.poster');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// =========================================================
// PANEL PELANGGAN - login/register terpisah dari panel petugas.
// Dipakai untuk beli tiket online + pembayaran sandbox.
// =========================================================
Route::get('/masuk', [CustomerAuthController::class, 'showLogin'])->name('user.login');
Route::post('/masuk', [CustomerAuthController::class, 'login'])->name('user.login.post');
Route::get('/daftar', [CustomerAuthController::class, 'showRegister'])->name('user.register');
Route::post('/daftar', [CustomerAuthController::class, 'register'])->name('user.register.post');

Route::middleware(['auth.customer'])->group(function () {
    Route::post('/keluar', [CustomerAuthController::class, 'logout'])->name('user.logout');
    Route::get('/tiket-saya', [PurchaseController::class, 'myTickets'])->name('purchase.my');
    Route::get('/beli/{showtime}', [PurchaseController::class, 'seats'])->name('purchase.seats');
    Route::post('/beli/{showtime}', [PurchaseController::class, 'checkout'])->name('purchase.checkout');
    Route::get('/pembayaran/{payment}', [PurchaseController::class, 'payment'])->name('purchase.payment');
    Route::post('/pembayaran/{payment}/metode', [PurchaseController::class, 'selectMethod'])->name('purchase.method');
    Route::post('/pembayaran/{payment}/konfirmasi-sandbox', [PurchaseController::class, 'confirmSandbox'])->name('purchase.sandbox');
    Route::get('/tiket/{sale}', [PurchaseController::class, 'success'])->name('purchase.success');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /*
     * CATATAN URUTAN PENTING:
     * Route aksi kelola (create/store/edit/...) HARUS didaftarkan sebelum route
     * view (index/show) yang memakai parameter {model}. Jika tidak, URL seperti
     * /movies/create akan ditangkap oleh route movies/{movie} dan melempar 404.
     */

    // =========================================================
    // KELOLA DATA - admin
    // =========================================================
    Route::middleware(['role:admin'])->group(function () {
        // Aset
        Route::resource('assets', AssetController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('asset-categories', AssetCategoryController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        // Inventori
        Route::resource('inventory-items', InventoryItemController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('inventory-categories', InventoryCategoryController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('stock-transactions', StockTransactionController::class)->only(['create', 'store']);
        // Master bioskop
        Route::resource('movies', MovieController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('studios', StudioController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::post('studios/{studio}/seats/generate', [SeatController::class, 'generate'])->name('seats.generate');
        Route::patch('seats/{seat}/toggle', [SeatController::class, 'toggle'])->name('seats.toggle');
        Route::resource('showtimes', ShowtimeController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        // Organisasi
        Route::resource('employees', EmployeeController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('departments', DepartmentController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('positions', PositionController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        // Pengguna
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });

    // =========================================================
    // TICKETING & TRANSAKSI - admin, supervisor, ticketing_staff
    // =========================================================
    Route::middleware(['role:admin,supervisor,ticketing_staff'])->group(function () {
        Route::get('ticketing', [TicketingController::class, 'index'])->name('ticketing.index');
        Route::resource('showtimes', ShowtimeController::class)->only(['index', 'show']);
        Route::resource('movies', MovieController::class)->only(['index', 'show']);
        Route::resource('studios', StudioController::class)->only(['index', 'show']);
        Route::resource('transactions', TicketSaleController::class)->only(['index', 'show']);
        Route::get('transactions/{transaction}/print', [TicketSaleController::class, 'print'])->name('transactions.print');
    });
    // Cancel transaksi - admin, supervisor
    Route::middleware(['role:admin,supervisor'])->group(function () {
        Route::post('transactions/{transaction}/cancel', [TicketSaleController::class, 'cancel'])->name('transactions.cancel');
    });

    // =========================================================
    // VIEW ASET - admin, supervisor, maintenance_staff
    // =========================================================
    Route::middleware(['role:admin,supervisor,maintenance_staff'])->group(function () {
        Route::resource('assets', AssetController::class)->only(['index', 'show']);
        Route::resource('asset-categories', AssetCategoryController::class)->only(['index']);
    });

    // =========================================================
    // VIEW INVENTORI - admin, supervisor, inventory_staff, maintenance_staff
    // =========================================================
    Route::middleware(['role:admin,supervisor,inventory_staff,maintenance_staff'])->group(function () {
        Route::resource('inventory-items', InventoryItemController::class)->only(['index', 'show']);
        Route::resource('inventory-categories', InventoryCategoryController::class)->only(['index']);
        Route::resource('stock-transactions', StockTransactionController::class)->only(['index', 'show']);
    });

    // =========================================================
    // VIEW ORGANISASI - admin, supervisor
    // =========================================================
    Route::middleware(['role:admin,supervisor'])->group(function () {
        Route::resource('employees', EmployeeController::class)->only(['index', 'show']);
        Route::resource('departments', DepartmentController::class)->only(['index']);
        Route::resource('positions', PositionController::class)->only(['index']);
    });

    // =========================================================
    // MAINTENANCE - admin, supervisor, maintenance_staff
    // =========================================================
    Route::middleware(['role:admin,supervisor,maintenance_staff'])->group(function () {
        Route::resource('maintenance', MaintenanceController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('maintenance/{maintenance}/assign', [MaintenanceController::class, 'assignTask'])->name('maintenance.assign');
        Route::patch('maintenance/tasks/{task}/status', [MaintenanceController::class, 'updateTaskStatus'])->name('maintenance.task-status');
    });

    // =========================================================
    // LAPORAN - admin, supervisor
    // =========================================================
    Route::middleware(['role:admin,supervisor'])->group(function () {
        Route::get('reports', [ReportsController::class, 'index'])->name('reports.index');
    });

    // =========================================================
    // PENGATURAN PROFIL - semua pengguna login
    // =========================================================
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
});
