<?php

use App\Http\Controllers\Tenant\ContractController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\InvoiceController;
use App\Http\Controllers\Tenant\ProfileController;
use App\Http\Controllers\Tenant\MaintenanceTicketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:tenant'])
    ->prefix('penyewa')
    ->name('tenant.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('kontrak', [ContractController::class, 'index'])->name('contracts.index');
        Route::get('kontrak/{contract}', [ContractController::class, 'show'])->name('contracts.show');
        Route::post('kontrak/{contract}/tanda-tangan', [ContractController::class, 'sign'])->name('contracts.sign');

        Route::get('tagihan', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('tagihan/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('tagihan/{invoice}/bayar-qris', [InvoiceController::class, 'payQris'])->name('invoices.pay-qris');
        Route::post('tagihan/{invoice}/cek-qris', [InvoiceController::class, 'checkQris'])->name('invoices.check-qris');

        Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('profil', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('keluhan', [MaintenanceTicketController::class, 'index'])->name('tickets.index');
        Route::get('keluhan/buat', [MaintenanceTicketController::class, 'create'])->name('tickets.create');
        Route::post('keluhan', [MaintenanceTicketController::class, 'store'])->name('tickets.store');
        Route::get('keluhan/{ticket}', [MaintenanceTicketController::class, 'show'])->name('tickets.show');
    });