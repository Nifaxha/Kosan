<?php

use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SurveyBookingController;
use App\Http\Controllers\Admin\TenantController;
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
    });