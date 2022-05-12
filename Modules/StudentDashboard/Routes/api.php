<?php


use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/student-topperlist/{enrollment}', [
            StudentDashboardController::class,
            'topperlist'
        ])->name('student_topperlist');
        Route::get('/check-enrollment/{enrollment}', [
            StudentDashboardController::class,
            'check_enrollment'
        ])->name('check_enrollment');
        Route::get('/course-faqs/{enrollment}',[
            CourseAssignmentController::class,
            'course_faqs'
        ])->name('course_faqs');
    });
