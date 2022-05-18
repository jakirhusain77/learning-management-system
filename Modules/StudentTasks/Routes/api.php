<?php

use Modules\StudentTasks\Http\Controllers\StudentTasksController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        // Route::get('/student/tasks', [
        //     StudentTasksController::class,
        //     'index'
        // ])->name('student.task');
        Route::apiResource('student/tasks', 'StudentTasksController');

    });
