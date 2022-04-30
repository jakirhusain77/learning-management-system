<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\NotificationController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::post('create-notification-for-specific-range', [
            NotificationController::class,
            'create_notification_for_specific_range'
        ])->name('notification.create_notification_for_specific_range');
        Route::post('create-notification-for-all',[
            NotificationController::class,
            'create_notification_for_all'
        ])->name('notification.create_notification_for_all');
        Route::apiResource('notification', 'NotificationController');

    });
