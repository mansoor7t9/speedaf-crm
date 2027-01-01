<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('crm:refresh-sheets', function () {
    \App\Support\SheetRefresh::run();
});
Schedule::command('crm:refresh-sheets')->everyMinute()
    ->when(fn() => \App\Support\SheetRefresh::pending())
    ->withoutOverlapping(5)->runInBackground();

// Auto-sync shipment statuses from Speedaf's public tracking every 30 minutes.
// NOTE: this only fires if something actually runs Laravel's scheduler
// (e.g. `php artisan schedule:work` as a long-running process, or a real
// OS cron calling `php artisan schedule:run` every minute). On Railway,
// the simplest setup is instead to add a second service in the same
// project with Start Command `php artisan shipments:sync-status` and a
// Cron Schedule of `*/30 * * * *` set directly on that service — in that
// case this scheduler entry is redundant but harmless to leave in place.
Schedule::command('shipments:sync-status')->everyFifteenMinutes()->withoutOverlapping(30);

// Google Sheet → Air orders, then Speedaf status for everything with a PK number.
// (On Railway use a cron service: php artisan sheets:sync-air && php artisan shipments:sync-status)
Schedule::command('sheets:sync-air')->everyFifteenMinutes()->withoutOverlapping(30);
