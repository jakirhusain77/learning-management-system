<?php


use Modules\StudentFrontendEnrollment\Http\Controllers\StudentFrontendEnrollmentController;
use Modules\StudentFrontendEnrollment\Http\Controllers\TaskController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/course-faqs-student/{enrollment}',[
            StudentFrontendEnrollmentController::class,
            'course_faqs'
        ])->name('course_faqs');
        Route::get('/topper-list-student/{enrollment}',[
            StudentFrontendEnrollmentController::class,
            'topper_list'
        ])->name('topper_list');
        Route::get('/result-listing/{enrollment}',[
            StudentFrontendEnrollmentController::class,
            'result_listing'
        ])->name('result_listing');
        Route::post('/submit-evaluation', [
            StudentFrontendEnrollmentController::class,
            'submit_evaluation'
        ])->name('submit_evaluation');

        Route::get('/get-task', [
            TaskController::class,
            'index'
        ])->name('get-task');
    });
