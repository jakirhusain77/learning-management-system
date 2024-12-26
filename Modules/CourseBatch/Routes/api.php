<?php

use Illuminate\Support\Facades\Route;
use Modules\CourseBatch\Http\Controllers\CourseBatchController;
use Modules\CourseBatch\Http\Controllers\EdmingleBatchController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/course-batches/{courseBatch}/logs', [
            CourseBatchController::class,
            'activityLogs'
        ])->name('course-batches.logs');
        Route::get('/edmingle-batches/{edmingleBatch}/activity', [
            EdmingleBatchController::class,
            'activity'
        ])->name('edmingleBatch.activity');
        Route::apiResource('edmingle-batches','EdmingleBatchController');
        Route::apiResource('course-batches', 'CourseBatchController');
        Route::post('/course-batches/status/change', [
            CourseBatchController::class,
            'changeStatus'
        ])->name('course-batches.status.change');

        Route::get('/search/course-batches', [
            CourseBatchController::class,
            'search'
        ])->name('course-batches.search');
        Route::get('/search/specific-course-batches', [
            CourseBatchController::class,
            'searchBatchesWithArray'
        ])->name('course-batches.specific.search');
        Route::get('/coursebatch/export', [
            CourseBatchController::class,
            'export'
        ]);
    });
