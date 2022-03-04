<?php

use Modules\Enrollment\Http\Controllers\EnrollmentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('enrollments', 'EnrollmentController');
        Route::get('/enrollments/export/csv', [
            EnrollmentController::class,
            'export'
        ])->name('enrollment.export.csv');
    });
