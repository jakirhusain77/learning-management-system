<?php

use Illuminate\Support\Facades\Route;
use Modules\CourseBatch\Http\Controllers\CourseBatchController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('course-batches', 'CourseBatchController');
        Route::get('/search/course-batches', [
            CourseBatchController::class,
            'search'
        ])->name('course-batches.search');
        Route::get('/search/specific-course-batches', [
            CourseBatchController::class,
            'searchBatchesWithArray'
        ])->name('course-batches.specific.search');
    });
