<?php

use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
       
        Route::get('/student-my-courses/get-all-enrollments', [
            StudentMyCoursesController::class,
            'getAllEnrollments'
        ])->name('student-my-courses.get-all-enrollments');

        Route::get('/student-my-courses/get-all-package-enrollments/{package_id}', [
            StudentMyCoursesController::class,
            'getEnrollmentRelatedToPackage'
        ])->name('student-my-courses.get-all-package-enrollments');

        Route::get('/student-my-courses/get-assignments/{enrollment}', [
            StudentMyCoursesController::class,
            'getAssignmentsRelatedToEnrollment'
        ])->name('student-my-courses.get-assignments');

        Route::apiResource('student-my-courses', 'StudentDashboardController');
    });
