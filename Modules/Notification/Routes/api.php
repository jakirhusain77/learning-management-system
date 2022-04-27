<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\NotificationController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::apiResource('notification', 'NotificationController');

    });
