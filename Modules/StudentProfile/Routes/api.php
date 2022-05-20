<?php


use Modules\StudentProfile\Http\Controllers\StudentProfileController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/student-profile', [
            StudentProfileController::class,
            'index'
        ])->name('student_profile.index');
        Route::get('getProfile', [
            StudentProfileController::class,
            'getProfile'
        ])->name('student_profile.getProfile');
        Route::get('getEnrollFormData', [
            StudentProfileController::class,
            'getEnrollFormData'
        ])->name('student_profile.getEnrollFormData');
    });
