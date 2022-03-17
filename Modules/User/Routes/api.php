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
        Route::apiResource('users', 'UserController');
        Route::get('/users/{user}/activity', [
            UserController::class,
            'activity'
        ])->name('users.activity');
        Route::get('/search/evaluators', [
            UserController::class,
            'search'
        ])->name('users.evaluators.search');
    });
