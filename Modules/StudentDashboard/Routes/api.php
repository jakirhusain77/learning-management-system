<?php


use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/student-topperlist/{enrollment}', [
            StudentDashboardController::class,
            'topperlist'
        ])->name('student_topperlist');

        Route::get('/student-dashboard/get-latest-pending-assignments', [
            StudentDashboardController::class,
            'getLatestFivePendingAssignment'
        ])->name('student-dashboard.get-latest-pending-assignments');

        Route::get('/student-dashboard/get-latest-class', [
            StudentDashboardController::class,
            'getLatestFiveClass'
        ])->name('student-dashboard.get-latest-class');

        Route::get('/student-dashboard/get-courses-for-assignment-submission', [
            StudentDashboardController::class,
            'coursesForAssignmentSubmission'
        ])->name('student-dashboard.get-courses-for-assignment-submission');

        Route::apiResource('student-dashboard', 'StudentDashboardController');
        Route::get('/check-enrollment/{enrollment}', [
            StudentDashboardController::class,
            'check_enrollment'
        ])->name('check_enrollment');
        Route::get('/course-faqs/{enrollment}',[
            CourseAssignmentController::class,
            'course_faqs'
        ])->name('course_faqs');
    });
