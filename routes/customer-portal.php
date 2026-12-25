<?php

use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\CustomerPortalPagesController;
use App\Http\Middleware\CustomerPortalHeaders;
use App\Http\Middleware\CustomerPortalSession;
use Illuminate\Support\Facades\Route;

Route::prefix('portal')->name('customer-portal.')->middleware(CustomerPortalHeaders::class)->group(function () {
    Route::get('/login', [CustomerPortalController::class, 'login'])->name('login');
    Route::post('/otp', [CustomerPortalController::class, 'requestOtp'])->name('otp.request');
    Route::get('/verify', [CustomerPortalController::class, 'verifyPage'])->name('verify');
    Route::post('/verify', [CustomerPortalController::class, 'verifyOtp'])->name('otp.verify');

    Route::middleware(CustomerPortalSession::class)->group(function () {
        Route::get('/', [CustomerPortalPagesController::class, 'home'])->name('home');
        Route::get('/riwayat', [CustomerPortalPagesController::class, 'history'])->name('history');
        Route::get('/perangkat', [\App\Http\Controllers\CustomerPortalDeviceController::class, 'show'])->name('device');
        Route::get('/akun', [CustomerPortalPagesController::class, 'account'])->name('account');
        Route::get('/invoice/{payment}/pdf', [CustomerPortalPagesController::class, 'invoice'])->whereNumber('payment')->name('invoice');
        Route::get('/invoice/{payment}/download', [CustomerPortalPagesController::class, 'downloadInvoice'])->whereNumber('payment')->name('invoice.download');
        Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('logout');
    });
});
