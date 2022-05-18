<?php

use Modules\StudentNotifications\Http\Controllers\StudentNotificationsController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {

        Route::post('/student/notifications/mark-as-read', [
            StudentNotificationsController::class,
            'markAsRead'
        ])->name('student/notifications');
        
        Route::post('/student/notifications/store-comment', [
            StudentNotificationsController::class,
            'storeComment'
        ])->name('student/store-comment');

        Route::apiResource('student/notifications', 'StudentNotificationsController');
    });
