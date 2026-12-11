<?php

use App\Services\OrderSlotService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('kueku:expire-orders', function (OrderSlotService $service): void {
    $expired = $service->expireOverdueOrders();
    $this->info("Expired {$expired} overdue unpaid order(s) and restored slots.");
})->purpose('Expire unpaid Kueku orders past 30 minutes and restore product slots');

Schedule::command('kueku:expire-orders')->everyMinute();
