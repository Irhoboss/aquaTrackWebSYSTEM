<?php

use Illuminate\Support\Facades\Schedule;

// Kada limang minuto, chine-check kung may offline sensor o due na inspection/replacement alert.
// Sa local setup, patakbuhin ang `php artisan schedule:work` para umandar ang scheduler.
Schedule::command('aquatrack:check')->everyFiveMinutes();
