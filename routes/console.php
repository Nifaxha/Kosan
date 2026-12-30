<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('kos:generate-monthly-invoices')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('kos:send-contract-expiry-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('kos:send-invoice-reminders')
    ->dailyAt('08:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();