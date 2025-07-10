<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\NotificationController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/notification/students', [
            NotificationController::class,
            'students'
        ])->name('notification.students');
        Route::post('create-notification-for-specific-range', [
            NotificationController::class,
            'create_notification_for_specific_range'
        ])->name('notification.create_notification_for_specific_range');
        Route::post('create-notification-for-all', [
            NotificationController::class,
            'create_notification_for_all'
        ])->name('notification.create_notification_for_all');
        Route::get('notification/comments/{notification_id}', [
            NotificationController::class,
            'comments_get'
        ])->name('notification.comments.get');
        Route::post('notification/comments/{notification_id}', [
            NotificationController::class,
            'comments_post'
        ])->name('notification.comments.post');

        Route::delete('delete-comment', [
            NotificationController::class,
            'delete_comment'
        ])->name('notification-comments.delete');

        Route::get('/search/category', [
            NotificationController::class,
            'search_category'
        ])->name('notification.search.category');
        Route::get('/search/specific-categories', [
            NotificationController::class,
            'searchCategoriesWithArray'
        ])->name('notification.specific.search-category');
        Route::get('/notification/tags', [
            NotificationController::class,
            'tags'
        ])->name('notification.tags');
        Route::put('/notification-edit/{notification}', [
            NotificationController::class,
            'update'
        ])->name('notification.update');
        Route::apiResource('notification', 'NotificationController');

        Route::post('text_editor/image_upload', [
            NotificationController::class,
            'image_upload'
        ])->name('text_editor.image_upload');

        Route::put( 'notification-status/{notification_id}', [
            NotificationController::class,
            'changeNotificationStatus'
        ])->name('notification.change.status');

        Route::get('notification/{id}', [
            NotificationController::class,
            'show'
        ])->name('notification.show');
        Route::put('notification/{id}', [
            NotificationController::class,
            'update'
        ])->name('notification.update');
    });
