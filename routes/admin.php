<?php

use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SurveyBookingController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\MaintenanceTicketController;
use App\Http\Controllers\Admin\NotificationLogController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('fasilitas', FacilityController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['fasilitas' => 'facility'])
            ->names('facilities');

        Route::resource('kamar', RoomController::class)
            ->except(['show'])
            ->parameters(['kamar' => 'room'])
            ->names('rooms');
        Route::patch('kamar/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.status');
        Route::patch('kamar/{room}/foto/{photo}/sampul', [RoomController::class, 'setCoverPhoto'])->name('rooms.photos.cover');
        Route::delete('kamar/{room}/foto/{photo}', [RoomController::class, 'destroyPhoto'])->name('rooms.photos.destroy');

        Route::get('survei', [SurveyBookingController::class, 'index'])->name('surveys.index');
        Route::patch('survei/{surveyBooking}/setujui', [SurveyBookingController::class, 'approve'])->name('surveys.approve');
        Route::patch('survei/{surveyBooking}/tolak', [SurveyBookingController::class, 'reject'])->name('surveys.reject');
        Route::patch('survei/{surveyBooking}/jadwalkan-ulang', [SurveyBookingController::class, 'reschedule'])->name('surveys.reschedule');
        Route::patch('survei/{surveyBooking}/selesai', [SurveyBookingController::class, 'complete'])->name('surveys.complete');

        Route::resource('penyewa', TenantController::class)
            ->except(['show', 'destroy'])
            ->parameters(['penyewa' => 'tenant'])
            ->names('tenants');

        Route::resource('kontrak', ContractController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['kontrak' => 'contract'])
            ->names('contracts');
        Route::patch('kontrak/{contract}/kirim', [ContractController::class, 'send'])->name('contracts.send');
        Route::patch('kontrak/{contract}/akhiri', [ContractController::class, 'terminate'])->name('contracts.terminate');

        Route::post('tagihan/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
        Route::resource('tagihan', InvoiceController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['tagihan' => 'invoice'])
            ->names('invoices');
        Route::post('tagihan/{invoice}/bayar-tunai', [InvoiceController::class, 'markCashPaid'])->name('invoices.cash');
        Route::post('tagihan/{invoice}/cek-qris', [InvoiceController::class, 'checkQris'])->name('invoices.check-qris');
        Route::post('tagihan/{invoice}/ingatkan', [InvoiceController::class, 'remind'])->name('invoices.remind');
        Route::patch('tagihan/{invoice}/batalkan', [InvoiceController::class, 'void'])->name('invoices.void');

        Route::get('keluhan', [MaintenanceTicketController::class, 'index'])->name('tickets.index');
        Route::get('keluhan/{ticket}', [MaintenanceTicketController::class, 'show'])->name('tickets.show');
        Route::patch('keluhan/{ticket}', [MaintenanceTicketController::class, 'update'])->name('tickets.update');

        Route::get('notifikasi', [NotificationLogController::class, 'index'])->name('notifications.index');

        Route::get('pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');
    });