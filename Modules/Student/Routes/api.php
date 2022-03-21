<?php

use Modules\Student\Http\Controllers\StudentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/custom/students', [
            StudentController::class,
            'searchCustom'
        ])->name('students.custom.search');
        Route::apiResource('students', 'StudentController');
    });
