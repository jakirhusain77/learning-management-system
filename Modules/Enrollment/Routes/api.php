<?php

use Modules\Enrollment\Http\Controllers\EnrollmentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/enrollments/import', [
            EnrollmentController::class,
            'import'
        ])->name('enrollment.import');
        Route::get('/enrollments/total', [
            EnrollmentController::class,
            'total'
        ])->name('enrollments.total');
        Route::post('/enrollments/package', [
            EnrollmentController::class,
            'storePackage'
        ])->name('enrollments.package.store');
        Route::apiResource('enrollments', 'EnrollmentController');
        Route::post('/enrollments/add/batch', [
            EnrollmentController::class,
            'addBatch'
        ])->name('enrollments.add.batch');
        Route::get('/enrollments/export/csv', [
            EnrollmentController::class,
            'export'
        ])->name('enrollment.export.csv');
        //        Route::post('/enrollments/make/active', [
        //            EnrollmentController::class,
        //            'activate'
        //        ])->name('enrollments.make.active');
    });
