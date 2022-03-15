<?php

use Modules\Enrollment\Http\Controllers\EnrollmentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('enrollments', 'EnrollmentController');
        Route::post('/enrollments/add/batch', [
            EnrollmentController::class,
            'addBatch'
        ])->name('enrollments.add.batch');
        Route::post('/enrollments/package', [
            EnrollmentController::class,
            'storePackage'
        ])->name('enrollments.package.store');
        Route::get('/enrollments/export/csv', [
            EnrollmentController::class,
            'export'
        ])->name('enrollment.export.csv');
    });
