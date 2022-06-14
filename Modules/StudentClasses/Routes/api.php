<?php

use Modules\StudentClasses\Http\Controllers\StudentClassesController;
use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        // Route::get('/student-classes/get-all-classes', [
        //     StudentClassesController::class,
        //     'getAllClass'
        // ])->name('student-classes.get-all-classes');

        Route::get('/student-classes/get-all-classes-by-course/{course_id}', [
            StudentClassesController::class,
            'getAllClassByCourse'
        ])->name('student-classes.get-all-classes-by-course');

        Route::get('/student-classes/get-all-classes-by-date/{date}', [
            StudentClassesController::class,
            'getAllClassByDate'
        ])->name('student-classes.get-all-classes-by-date');

        Route::get('/student-classes/get-courses', [
            StudentDashboardController::class,
            'coursesForClass'
        ])->name('student-classes.get-courses');

        Route::get('/student-classes/getClassDetails/{param}', [
            StudentClassesController::class,
            'getClassDetails'
        ])->name('student-classes.getClassDetails');

        Route::get('/student-classes/getAllClass/{param}/{date?}', [
            StudentClassesController::class,
            'getAllClass'
        ])->name('student-classes.getAllClass');



        Route::apiResource('student-classes', 'StudentClassesController');
    });
