<?php

use Modules\Student\Http\Controllers\StudentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/custom/students', [
            StudentController::class,
            'searchCustom'
        ])->name('students.custom.search');
        Route::get('/search/students', [
            StudentController::class,
            'search'
        ])->name('students.search');
        Route::get('/students/profile/{student}', [
            StudentController::class,
            'show_profile'
        ])->name('students.profile.show');
        Route::apiResource('students', 'StudentController');
    });
