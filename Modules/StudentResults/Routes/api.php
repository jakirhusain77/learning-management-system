<?php

use Illuminate\Support\Facades\Route;
use Modules\StudentResults\Http\Controllers\StudentResultsController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::get('/student-results/index/{student_id}/{course_id}/{batch_id}', [
            StudentResultsController::class,
            'index'
        ])->name('student-results.index');
        // Route::apiResource('student-results', 'StudentResultsController');

    });
