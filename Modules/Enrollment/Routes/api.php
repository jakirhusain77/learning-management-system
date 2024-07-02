<?php

use Illuminate\Support\Facades\Route;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\Enrollment\Http\Controllers\EnrollmentCSVReportController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::put('/enrollments/certificate/status/update', [
            EnrollmentController::class,
            'updateCertifiedStatus'
        ])->name('enrollments.status.update');
        Route::post('/enrollments/certify', [
            EnrollmentController::class,
            'certify'
        ])->name('enrollments.certify');

        Route::post('/enrollments/un-certify', [
            EnrollmentController::class,
            'unCertify'
        ])->name('enrollments.un-certify');

        Route::post('/enrollments/import', [
            EnrollmentController::class,
            'importFile'
        ])->name('enrollments.import');
        Route::put('/enrollments/{enrollment}/update/mcq', [
            EnrollmentController::class,
            'updateMcq'
        ])->name('enrollments.update.mcq');
        Route::get('/enrollments/total', [
            EnrollmentController::class,
            'total'
        ])->name('enrollments.total');
        Route::post('/enrollments/package', [
            EnrollmentController::class,
            'storePackageEnrollment'
        ])->name('enrollments.package.store');

        Route::post('/enrollments/bootcamp', [
            EnrollmentController::class,
            'storeBootcampEnrollment'
        ])->name('enrollments.bootcamp.store');

        Route::post('/enrollments/bootcamp/additional', [
            EnrollmentController::class,
            'storeBootcampAdditionalEnrollment'
        ])->name('enrollments.bootcamp.additional-course.store');

        Route::get('/search/enrollments', [
            EnrollmentController::class,
            'search'
        ])->name('enrollments.search');
        Route::get('/search/specific-enrollments', [
            EnrollmentController::class,
            'searchEnrollmentsWithArray'
        ])->name('enrollments.specific.search');
        Route::apiResource('enrollments', 'EnrollmentController');
        Route::get('/search/bootcamp', [
            EnrollmentController::class,
            'search_bootcamp'
        ])->name('enrollments.getBootcamp');
        Route::get('/search/specific-bootcamp', [
            EnrollmentController::class,
            'searchBootcampWithArray'
        ])->name('enrollments.specific.search');
        Route::post('/enrollments/add/batch', [
            EnrollmentController::class,
            'addBatch'
        ])->name('enrollments.add.batch');
        Route::get('/enrollments/export/csv', [
            EnrollmentController::class,
            'export'
        ])->name('enrollment.export.csv');
        Route::get('/enrollments/books/export/csv', [
            EnrollmentController::class,
            'exportBooksList'
        ])->name('enrollments.books.export.csv');
        Route::post('/enrollments/make/active', [
            EnrollmentController::class,
            'activate'
        ])->name('enrollments.make.active');

         Route::post('/enrollments/make/deactive', [
            EnrollmentController::class,
            'deactivate'
        ])->name('enrollments.make.deactive');

        Route::get('/enrollments/{enrollment_id}/activity', [
            EnrollmentController::class,
            'activity'
        ])->name('enrollment.activity');

        Route::get('enrollment-csv-report', [
            EnrollmentCSVReportController::class,
            'enrollment_csv_report'
        ])->name('enrollment-csv-report');
        Route::post('enrollment-csv-report', [
            EnrollmentCSVReportController::class,
            'enrollment_csv_store'
        ])->name('enrollment-csv-report');
        Route::get('/enrollment-csv-report-export/{enrollment_csv_report}', [
            EnrollmentCSVReportController::class,
            'enrollment_csv_report_export'
        ])->name('enrollment-csv-report-export');
        Route::get('enrollments/dashboard/list', [
            EnrollmentController::class,
            'enrollmentsDashboardData'
        ])->name('enrollments.dashboard.list');

        Route::post('enrollments/migrate_batch/{enrollment}', [
            EnrollmentController::class,
            'migrateBatch'
        ])
            ->name('enrollments.migrate-batch')
            ->where('enrollment', '[0-9]+');

        Route::post('enrollments/migrate_course/{enrollment}', [
            EnrollmentController::class,
            'migrateCourse'
        ])
            ->name('enrollments.migrate-course')
            ->where('enrollment', '[0-9]+');

        Route::post('enrollments/migrate_bootcamp/{enrollment}', [
            EnrollmentController::class,
            'migrateBootcamp'
        ])
            ->name('enrollments.migrate-bootcamp')
            ->where('enrollment', '[0-9]+');

        Route::get('edmingle-tutors',[EnrollmentController::class, 'getTutors']);
        Route::get('compare-batch', [EnrollmentController::class, 'compareBatch']);
        Route::post('multiple_migrate_batch', [EnrollmentController::class, 'multipleMigrateBatch']);
    });
