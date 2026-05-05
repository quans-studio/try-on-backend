<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('horizon:snapshot')->everyFiveMinutes();

// Schedule::command('sanctum:prune-expired --hours=0')->everyFifteenMinutes();
// Schedule::command('sanctum:prune-refresh-expired --hours=0')->hourly();
// Schedule::command('model:prune')->everySixHours();
//
// Schedule::command('telescope:prune --hours=24')->hourly()
//    ->when(config('telescope.enabled'));
