<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated Scheduled Manager Daily Summary Report (Checked every minute against manager set time in Africa/Dar_es_Salaam)
Schedule::command('inns:send-manager-daily-reports')->everyMinute();

// Automated 08:00 AM EAT Daily Executive Report SMS to every Active Tenant Owner
Schedule::command('inns:send-owner-daily-reports')->everyMinute();
