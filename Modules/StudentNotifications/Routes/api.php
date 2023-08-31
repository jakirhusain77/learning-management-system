<?php

use Modules\StudentNotifications\Http\Controllers\StudentNotificationsController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('v1')
    ->group(function () {

        Route::post('/student/notifications/mark-as-read', [
            StudentNotificationsController::class,
            'markAsRead'
        ])->name('student/notifications');
        
        Route::post('/student/notifications/store-comment', [
            StudentNotificationsController::class,
            'storeComment'
        ])->name('student/notifications/store-comment');

        Route::get('/student/notifications/get-all-comment/{notification_id}', [
            StudentNotificationsController::class,
            'getAllComments'
        ])->name('student.notifications.get-all-comment');
        Route::get('/getAllNotificationCount/unread', [
            StudentNotificationsController::class,
            'getUnread'
        ])->name('student.getUnreadNotification');
        Route::get('/bellNotification/unread', [
            StudentNotificationsController::class,
            'getUnreadDetails'
        ])->name('student.getUnreadDetails');
        Route::get('/getALlNotificationTags', [
            StudentNotificationsController::class,
            'getTags'
        ])->name('student.getTags');
        Route::get('/getAllNotification', [
            StudentNotificationsController::class,
            'getAllNotification'
        ])->name('student.getAllNotification');

        Route::apiResource('student/notifications', 'StudentNotificationsController');
    });
