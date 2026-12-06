<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tutup QRIS pending yang sudah lewat masa berlaku.
Schedule::command('qris:expire')->everyMinute()->withoutOverlapping();
