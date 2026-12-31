<?php

use App\Http\Controllers\Public\RoomController;
use App\Http\Controllers\Public\SurveyBookingController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [RoomController::class, 'index'])->name('home');
Route::get('/kamar/{room:slug}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/kamar/{room:slug}/slot', [RoomController::class, 'slots'])->name('rooms.slots');
Route::post('/kamar/{room:slug}/survei', [SurveyBookingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('survey.store');
Route::get('/survei/{bookingCode}', [SurveyBookingController::class, 'show'])->name('survey.status');

Route::middleware('auth')->get('/dashboard', function (Request $request): RedirectResponse {
    return redirect()->route($request->user()->role->dashboardRoute());
})->name('dashboard');

Route::middleware('auth')
    ->prefix('files')
    ->name('files.')
    ->group(function () {
        Route::get('ktp/{tenantProfile}', [\App\Http\Controllers\PrivateFileController::class, 'ktp'])->name('ktp');
        Route::get('kontrak/{contract}/pdf', [\App\Http\Controllers\PrivateFileController::class, 'contractPdf'])->name('contracts.pdf');
        Route::get('kontrak/{contract}/tanda-tangan', [\App\Http\Controllers\PrivateFileController::class, 'contractSignature'])->name('contracts.signature');
        Route::get('tagihan/{invoice}/kuitansi', [\App\Http\Controllers\PrivateFileController::class, 'invoiceReceipt'])->name('invoices.receipt');
        Route::get('keluhan/foto/{photo}', [\App\Http\Controllers\PrivateFileController::class, 'ticketPhoto'])->name('tickets.photo');
    });

Route::post('webhooks/midtrans', \App\Http\Controllers\Webhook\MidtransWebhookController::class)
    ->name('webhooks.midtrans');

require __DIR__.'/tenant.php';
require __DIR__.'/admin.php';

if (file_exists(__DIR__.'/settings.php')) {
    require __DIR__.'/settings.php';
}