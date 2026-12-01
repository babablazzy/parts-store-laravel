<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cancel unpaid orders whose stock reservation ran out (checks the gateway first).
Schedule::command('orders:release-expired')->everyFiveMinutes()->withoutOverlapping();

// Poll carriers for tracking updates (GIG Logistics has no webhooks).
Schedule::command('shipments:sync-tracking')->everyThirtyMinutes()->withoutOverlapping();

// Nightly database backup, and a weekly test restore of the newest backup.
Schedule::command('backup:database')->dailyAt('02:30')->withoutOverlapping()->onOneServer();
Schedule::command('backup:verify')->weeklyOn(0, '03:30')->withoutOverlapping()->onOneServer();
