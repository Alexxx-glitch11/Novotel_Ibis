<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas meja otomatis bila bukti tidak dikirim tepat waktu / verifikasi melewati batas.
Schedule::command('reservations:expire-unpaid')->everyMinute()->withoutOverlapping();
