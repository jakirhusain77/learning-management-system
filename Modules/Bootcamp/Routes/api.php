<?php

use Illuminate\Support\Facades\Route;
use Modules\Bootcamp\Http\Controllers\BootcampController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/bootcamps', [BootcampController::class, 'index']);
        Route::get('/bootcamps/search', [BootcampController::class, 'search']);
        Route::post('/bootcamps/books', [
            BootcampController::class,
            'storeBootcampBooks'
        ]);
        Route::put('/bootcamps/{bootcamp}/books', [
            BootcampController::class,
            'updateBootcampBooks'
        ]);
        Route::get('search/all_bootcamp', [BootcampController::class, 'all_bootcamps']);
        Route::get('search/specific-bootcamp-list', [BootcampController::class, 'specific_bootcamp_list']);
        Route::get('student_specific_bootcamps', [BootcampController::class, 'student_specific_bootcamps']);
        Route::get('/bootcamps/book_master/export', [
            BootcampController::class,
            'export'
        ]);
        Route::get('/bootcamps/{bootcamp_id}/activity', [
            BootcampController::class,
            'activity'
        ])->name('bootcamps.activity');
    });
