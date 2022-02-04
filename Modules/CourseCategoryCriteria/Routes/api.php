<?php

use Modules\CourseCategoryCriteria\Http\Controllers\CourseCategoryCriteriaController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/course-category-criteria', [
            CourseCategoryCriteriaController::class,
            'store'
        ])->name('course-category-criteria.store');
        Route::put('/course-category-criteria/{course_category_criteria}', [
            CourseCategoryCriteriaController::class,
            'update'
        ])->name('course-category-criteria.update');
    });
