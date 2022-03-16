<?php

use Modules\CourseBatch\Http\Controllers\CourseBatchController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('course-batches', 'CourseBatchController');
        Route::get('/search/course-batches', [
            CourseBatchController::class,
            'search'
        ])->name('course-batches.search');
    });
