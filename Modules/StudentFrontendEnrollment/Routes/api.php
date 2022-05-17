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


        Route::get('students/{enrollment}/tasks', [
            TaskController::class,
            'index'
        ])->name('students.enrollment.tasks.index');
        Route::get('/student/projects/{project}/tasks/{id}', [
            TaskController::class,
            'show'
        ])->name('student.projects.tasks.show');
        Route::post('student/projects/{project}/tasks/{id}', [
            TaskController::class,
            'update'
        ])->name('student.projects.tasks.attachment.update');

        Route::post('/student/projects/{project}/tasks/{id}/change-column', [
            TaskController::class,
            'changeTaskColumn'
        ])->name('student.tasks.change-column');

        Route::get('student/projects/{project}/tasks/{id}/comments', [
            TaskController::class,
            'indexComment'
        ])->name('student.tasks.comments.index');

        Route::post('/student/projects/{project}/tasks/{id}/comments', [
            TaskController::class,
            'storeComment'
        ])->name('student.tasks.comments.store');
    });
