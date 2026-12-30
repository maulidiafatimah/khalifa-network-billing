<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\CollectorDepositController;
use App\Http\Controllers\WhatsAppGatewayController;
use App\Http\Controllers\GlobalDueDateController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ServicePointController;
use App\Http\Controllers\KolektorMitraController;
use App\Http\Controllers\LaporanController;

/*
|--------------------------------------------------------------------------
| Web Routes - PT Khalifa Network Solution
|--------------------------------------------------------------------------
*/

// ==========================================================
// AUTHENTICATION
// ==========================================================

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login', [AuthController::class, 'showLogin']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


// ==========================================================
// ROUTE SETELAH LOGIN
// ==========================================================

Route::middleware(['auth'])->group(function () {

    // ======================================================
    // ADMIN
    // Full Access
    // ======================================================

    Route::middleware(['admin'])->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Billing
        Route::get('/billing', [BillingController::class, 'index'])
            ->name('billing');

        // Paket Internet
        Route::get('/paket', [PaketController::class, 'index'])
            ->name('paket');

        Route::post('/paket', [PaketController::class, 'store'])
            ->name('paket.store');

        Route::put('/paket/{id}', [PaketController::class, 'update'])
            ->name('paket.update');

        Route::delete('/paket/{id}', [PaketController::class, 'destroy'])
            ->name('paket.destroy');

        // Pelanggan
        Route::get('/pelanggan', [PelangganController::class, 'index'])
            ->name('pelanggan');

        Route::post('/pelanggan', [PelangganController::class, 'store'])
            ->name('pelanggan.store');

        Route::put('/pelanggan/{id}', [PelangganController::class, 'update'])
            ->name('pelanggan.update');

        Route::delete('/pelanggan/{id}', [PelangganController::class, 'destroy'])
            ->name('pelanggan.destroy');

        Route::post('/pelanggan/import', [PelangganController::class, 'import'])
            ->name('pelanggan.import');

        Route::get('/pelanggan/download-template', [PelangganController::class, 'downloadTemplate'])
            ->name('pelanggan.download-template');

        // Pembayaran
        Route::get('/pembayaran', [PembayaranController::class, 'index'])
            ->name('pembayaran.index');

        Route::post('/pembayaran', [PembayaranController::class, 'store'])
            ->name('pembayaran.store');

        Route::delete('/pembayaran/{id}', [PembayaranController::class, 'destroy'])
            ->name('pembayaran.destroy');

        // Validasi pembayaran Kolektor (akses admin saja)
        Route::get('/pembayaran/validasi', [PembayaranController::class, 'validationIndex'])
            ->name('pembayaran.validasi');

        Route::post('/pembayaran/validasi/{id}', [PembayaranController::class, 'validateSubmission'])
            ->name('pembayaran.validasi.update');

        // Setoran tunai Kolektor (khusus admin)
        Route::get('/setoran-kolektor', [CollectorDepositController::class, 'adminIndex'])
            ->name('setoran.index');
        Route::post('/setoran-kolektor/{id}/validasi', [CollectorDepositController::class, 'validateDeposit'])
            ->name('setoran.validasi');

        // WhatsApp Web reminder (khusus admin)
        Route::get('/whatsapp-gateway', [WhatsAppGatewayController::class, 'index'])->name('whatsapp.index');
        Route::get('/whatsapp-gateway/connection', [WhatsAppGatewayController::class, 'connection'])->name('whatsapp.connection');
        Route::post('/whatsapp-gateway/disconnect', [WhatsAppGatewayController::class, 'disconnect'])->middleware('throttle:3,1')->name('whatsapp.disconnect');
        Route::get('/whatsapp-gateway/invoice-pdf/{id}', [WhatsAppGatewayController::class, 'invoicePdf'])->name('whatsapp.invoice.pdf');
        Route::post('/whatsapp-gateway/retry/{id}', [WhatsAppGatewayController::class, 'retry'])->name('whatsapp.retry');
        Route::get('/whatsapp-gateway/due-date', [WhatsAppGatewayController::class, 'dueDate'])->name('whatsapp.due-date');
        Route::post('/whatsapp-gateway/settings', [WhatsAppGatewayController::class, 'updateSettings'])->name('whatsapp.settings');
        Route::post('/whatsapp-gateway/recipient/{id}', [WhatsAppGatewayController::class, 'recipient'])->name('whatsapp.recipient');
        Route::post('/whatsapp-gateway/queue/customer/{id}', [WhatsAppGatewayController::class, 'queueOne'])->name('whatsapp.queue');
        Route::post('/whatsapp-gateway/invoice-recipient/{id}', [WhatsAppGatewayController::class, 'invoiceRecipient'])->name('whatsapp.invoice-recipient');
        Route::post('/whatsapp-gateway/invoice/customer/{id}', [WhatsAppGatewayController::class, 'queueLatestInvoice'])->name('whatsapp.invoice.queue');
        Route::post('/whatsapp-gateway/prepare', [WhatsAppGatewayController::class, 'prepareToday'])->name('whatsapp.prepare');
        Route::post('/whatsapp-gateway/reminder/{id}/open', [WhatsAppGatewayController::class, 'open'])->name('whatsapp.open');
        Route::post('/whatsapp-gateway/reminder/{id}/confirm', [WhatsAppGatewayController::class, 'confirm'])->name('whatsapp.confirm');

        // Invoice
        Route::get('/invoice', [PembayaranController::class, 'indexInvoice'])
            ->name('invoice.index');

        Route::get('/invoice/print/{id}', [PembayaranController::class, 'print'])
            ->name('invoice.print');

        // History
        Route::get('/pembayaran/history', [PembayaranController::class, 'history'])
            ->name('pembayaran.history');

        // Settings & User Management
        Route::get('/settings', [SettingController::class, 'index'])
            ->name('settings.index');

        // Manajemen Pengguna
        Route::get('/pengguna', [SettingController::class, 'usersIndex'])
            ->name('pengguna.index');

        Route::post('/settings/update', [SettingController::class, 'updateName'])
            ->name('settings.updateName');

        Route::post('/settings/users', [SettingController::class, 'userStore'])
            ->name('settings.users.store');

        Route::put('/settings/users/{id}', [SettingController::class, 'update'])
            ->name('settings.users.update');

        Route::delete('/settings/users/{id}', [SettingController::class, 'userDestroy'])
            ->name('settings.users.destroy');

        Route::post('/settings/update-due-date', [GlobalDueDateController::class, 'update'])
            ->name('settings.updateDueDate');
        Route::post('/settings/collectors/{id}/customers', [SettingController::class, 'updateCollectorCustomers'])
            ->name('settings.collectors.customers');

        // Service
        Route::get('/titik-layanan', [ServicePointController::class, 'index'])
            ->name('service-points.index');

        Route::post('/titik-layanan', [ServicePointController::class, 'store'])
            ->name('service-points.store');
        Route::get('/titik-layanan/{id}', [ServicePointController::class, 'show'])
            ->name('service-points.show');

        Route::put('/titik-layanan/{id}', [ServicePointController::class, 'update'])
            ->name('service-points.update');

        Route::delete('/titik-layanan/{id}', [ServicePointController::class, 'destroy'])
            ->name('service-points.destroy');

        // Kolektor & Mitra
        Route::get('/kolektor-mitra', [KolektorMitraController::class, 'index'])
            ->name('kolektor-mitra.index');

        Route::post('/kolektor-mitra', [KolektorMitraController::class, 'store'])
            ->name('kolektor-mitra.store');

        Route::put('/kolektor-mitra/{id}', [KolektorMitraController::class, 'update'])
            ->name('kolektor-mitra.update');

        Route::post('/kolektor-mitra/{id}/customers', [KolektorMitraController::class, 'updateCustomers'])
            ->name('kolektor-mitra.customers.update');
            });



            Route::post('/settings/update-loading-message', [
                    SettingController::class,
                    'updateLoadingMessage'
                ])->middleware('admin')->name('settings.updateLoadingMessage');
        // Legacy proof route removed: feature is disabled and no proof action exists.

// ======================================================
// ADMIN + MANAGER
// Monitoring
// ======================================================

Route::middleware(['role:manager'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Billing
    Route::get('/billing', [BillingController::class, 'index'])
        ->name('billing');

    // Pelanggan - Lihat
    Route::get('/pelanggan', [PelangganController::class, 'index'])
        ->name('pelanggan');

    // Invoice
    Route::get('/invoice', [PembayaranController::class, 'indexInvoice'])
        ->name('invoice.index');

    Route::get('/invoice/print/{id}', [PembayaranController::class, 'print'])
        ->name('invoice.print');

    // Riwayat Pembayaran
    Route::get('/pembayaran/history', [PembayaranController::class, 'history'])
        ->name('pembayaran.history');

    // Pelaporan Admin dan Manager
    Route::get('/pelaporan', [LaporanController::class, 'index'])
        ->name('pelaporan.index');
});


    // ======================================================
    // KOLEKTOR
    // Pembayaran Tunai
    // ======================================================

    Route::middleware(['role:kolektor'])->group(function () {

        Route::get('/kolektor/pembayaran', [PembayaranController::class, 'index'])
            ->name('kolektor.pembayaran');

        Route::post('/kolektor/pembayaran', [PembayaranController::class, 'store'])
            ->name('kolektor.pembayaran.store');

        Route::get('/kolektor/pembayaran/{id}/struk', [PembayaranController::class, 'struk'])
            ->name('kolektor.pembayaran.struk');
        Route::post('/kolektor/pembayaran/{id}/koreksi', [PembayaranController::class, 'resubmit'])
            ->name('kolektor.pembayaran.koreksi');

        Route::get('/kolektor/setoran', [CollectorDepositController::class, 'index'])
            ->name('kolektor.setoran');
        Route::post('/kolektor/setoran', [CollectorDepositController::class, 'store'])
            ->name('kolektor.setoran.store');

        Route::get('/kolektor/riwayat', [PembayaranController::class, 'history'])
            ->name('kolektor.riwayat');
    });


    // ======================================================
    // PELANGGAN
    // Portal Pelanggan
    // ======================================================
    //
    // BELUM DIBUAT DULU.
    // Nanti setelah Controller + View Portal Pelanggan selesai,
    // route pelanggan akan ditambahkan di sini.
    //

});


// Portal pelanggan (sesi terpisah dari staf)
require __DIR__ . '/customer-portal.php';

// GenieACS NBI: monitoring for Admin/Manager, mapping for Admin only.
Route::middleware(['auth', 'role:manager'])->group(function () {
    Route::get('/perangkat', [\App\Http\Controllers\GenieAcsController::class, 'index'])->name('genieacs.index');
    Route::get('/perangkat/ringkasan', [\App\Http\Controllers\GenieAcsController::class, 'summary'])->name('genieacs.summary');
});
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/perangkat/hubungkan', [\App\Http\Controllers\GenieAcsController::class, 'linkForm'])->name('genieacs.link');
    Route::post('/perangkat/hubungkan', [\App\Http\Controllers\GenieAcsController::class, 'store'])->name('genieacs.store');
    Route::delete('/perangkat/pemetaan/{link}', [\App\Http\Controllers\GenieAcsController::class, 'destroy'])->whereNumber('link')->name('genieacs.destroy');
});

Route::get('/ringkasan-detail/{scope}/{kind}', [\App\Http\Controllers\StatisticDetailController::class, 'show'])->middleware(['auth','role:manager','throttle:90,1'])->name('statistics.detail');

Route::middleware(['auth','admin','throttle:5,1'])->group(function () {
    Route::post('/settings/database/backup', [\App\Http\Controllers\DatabaseBackupController::class,'download'])->name('settings.database.backup');
    Route::post('/settings/database/preview', [\App\Http\Controllers\DatabaseBackupController::class,'preview'])->name('settings.database.preview');
    Route::post('/settings/database/restore', [\App\Http\Controllers\DatabaseBackupController::class,'restore'])->name('settings.database.restore');
});
