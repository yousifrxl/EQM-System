<?php

use App\Services\PreventiveService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('mems:check-preventive', function (PreventiveService $preventive) {
    $this->info($preventive->checkAll().' schedule(s) changed status.');
})->purpose('Mark preventive maintenance as upcoming or overdue and send alerts');

// Used where a scheduler is set up. Without one, the first page opened each day does the same check.
Schedule::command('mems:check-preventive')->dailyAt('06:00');
