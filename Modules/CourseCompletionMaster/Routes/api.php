<?php

use Illuminate\Support\Facades\Route;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/course-completion-master/export', [
            CourseCompletionMasterController::class,
            'export'
        ])->name('course-completion-master.export');

        Route::get('/course-completion-master/generate-certificate/{enrollment}', [
            CourseCompletionMasterController::class,
            'generateCertificate'
        ])->name('course-completion-master.generate-certificate');
        
        Route::get('/course-completion-master/marksheet_calculation/{enrollment}', [
            CourseCompletionMasterController::class,
             'marksheetCalculation'
         ])->name('course-completion-master.marksheet_calculation');

        Route::post('/course-completion-master/{enrollment}/send/email', [
            CourseCompletionMasterController::class,
            'sendEmail'
        ])->name('course-completion-master.send-email');

        Route::get('/course-completion-master/remove-certificate/{enrollment}', [
            CourseCompletionMasterController::class,
            'removeCertificate'
        ])->name('course-completion-master.remove-certificate');
        
        Route::apiResource(
            'course-completion-master',
            'CourseCompletionMasterController'
        );
        
    });

