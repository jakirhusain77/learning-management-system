<?php

use Modules\StudentTasks\Http\Controllers\StudentTasksController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/task/{course}/{project}', [
            StudentTasksController::class,
            'index'
        ])
            ->name('student.tasks.index')
            ->where('course', '[0-9]+')
            ->where('project', '[0-9]+');

        Route::get('/default-course-project', [
            StudentTasksController::class,
            'defaultCourseProject'
        ])
            ->name('student.tasks.index')
            ->where('course', '[0-9]+')
            ->where('package', '[0-9]+');

        /**
         * previous routes
         */
        Route::post('/student/tasks/add-comment', [
            StudentTasksController::class,
            'addComment'
        ])->name('student.add-comment');

        Route::post('/student/tasks/add-attachments/{task_id}', [
            StudentTasksController::class,
            'addAttachments'
        ])->name('student.add-attachments');

        Route::post('/student/tasks/moveTaskPosition', [
            StudentTasksController::class,
            'moveTaskPosition'
        ])->name('student.moveTaskPosition');

        Route::get('/student/tasks/get-attachments/{task_id}', [
            StudentTasksController::class,
            'getAllTaskFiles'
        ])->name('student.get-attachments');

        Route::get('/student/tasks/get-comments/{task_id}', [
            StudentTasksController::class,
            'getAllComments'
        ])->name('student.get-comments');

        // Route::get('/student/tasks/get-list/{course_id}/{batch_id}', [
        //     StudentTasksController::class,
        //     'index'
        // ])->name('student.get-list');

        Route::apiResource('student/tasks', 'StudentTasksController');
    });

Route::middleware(['auth:student', 'json.response'])
    ->prefix('student/v1')
    ->group(function () {
        Route::post('/task/attachment/{task_id}', [
            StudentTasksController::class,
            'addAttachmentsStudent'
        ])->name('student.add-attachments-student');
    });
