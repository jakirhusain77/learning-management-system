<?php

use Modules\Student\Http\Controllers\StudentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/custom/students', [
            StudentController::class,
            'searchCustom'
        ])->name('students.custom.search');
        Route::get('/search/students', [
            StudentController::class,
            'search'
        ])->name('students.search');
        Route::get('/students/profile/{student}', [
            StudentController::class,
            'show_profile'
        ])->name('students.profile.show');

        Route::get('/students/enrollment-form-data/{student}', [
            StudentController::class,
            'show_enrollment_form_data'
        ])->name('students.enrollment-form-data');
        Route::get('/students/enrollments/{student}', [
            StudentController::class,
            'show_enrollments'
        ])->name('students.enrollments');
        Route::apiResource('students', 'StudentController');
    });
