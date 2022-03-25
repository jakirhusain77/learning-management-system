<?php

use Modules\CourseCategory\Http\Controllers\CourseCategoryController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/course-categories', [
            CourseCategoryController::class,
            'search'
        ])->name('course-categories.search');
        Route::post('/course-categories/transfer-to-other', [
            CourseCategoryController::class,
            'transferToOther'
        ])->name('course-categories.transfer-to-other');
        Route::apiResource('course-categories', 'CourseCategoryController');
    });
