<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Finish or refund orders that are still open
Schedule::command('telegram:sync')->everyMinute()->withoutOverlapping(10);
Schedule::command('followers:sync')->everyMinute()->withoutOverlapping(10);
Schedule::command('playground:sync')->everyMinute()->withoutOverlapping(10);
Schedule::command('proxies:sync')->everyMinute()->withoutOverlapping(10);

// Send broadcast emails, a few each minute. Keep this one last.
Schedule::command('broadcast:send')->everyMinute()->withoutOverlapping(10);