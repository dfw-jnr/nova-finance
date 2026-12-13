<?php

use App\Services\RecurringProcessor;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('nova:recurring', function (RecurringProcessor $processor) {
    $count = $processor->processDue();
    $this->info("Created {$count} recurring transaction(s).");
})->purpose('Record recurring income and bills that have fallen due');

Schedule::command('nova:recurring')->dailyAt('00:05');
