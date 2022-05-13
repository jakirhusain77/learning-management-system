<?php

use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
       
        Route::get('/student-my-courses/get-all-enrollments', [
            StudentMyCoursesController::class,
            'getAllEnrollments'
        ])->name('student-my-courses.get-all-enrollments');

        Route::apiResource('student-my-courses', 'StudentDashboardController');
    });
