<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\UserController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/user/permissions', [
            UserController::class,
            'permissions'
        ])->name('permissions.user.index');
        Route::get('/users/{user}/activity', [
            UserController::class,
            'activity'
        ])->name('users.activity');
        Route::get('/search/users', [UserController::class, 'search'])->name(
            'users.search'
        );

        Route::get('users/notifications', [
            UserController::class,
            'notifications'
        ])->name('users.notifications.index');

        Route::get('users/notifications/un-read', [
            UserController::class,
            'undReadNotifications'
        ])->name('users.notifications.un-read');
        Route::apiResource('users', 'UserController');
    });
