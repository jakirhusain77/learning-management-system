<?php

use Modules\StudentClasses\Http\Controllers\StudentClassesController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/student-classes/get-all-classes', [
            StudentClassesController::class,
            'getAllClass'
        ])->name('student-classes.get-all-classes');

        Route::get('/student-classes/get-all-classes-by-course/{course_id}', [
            StudentClassesController::class,
            'getAllClassByCourse'
        ])->name('student-classes.get-all-classes-by-course');

        Route::get('/student-classes/get-all-classes-by-date/{date}', [
            StudentClassesController::class,
            'getAllClassByDate'
        ])->name('student-classes.get-all-classes-by-date');

        Route::apiResource('student-classes', 'StudentClassesController');
    });
