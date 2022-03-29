<?php

use Modules\CourseCriteria\Http\Controllers\CourseCriteriaController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/course-criteria', [
            CourseCriteriaController::class,
            'store'
        ])->name('course-criteria.store');
        Route::put('/course-criteria/{course_criteria}', [
            CourseCriteriaController::class,
            'update'
        ])->name('course-criteria.update');
    });
