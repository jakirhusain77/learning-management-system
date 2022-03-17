<?php

use Modules\Course\Http\Controllers\CourseController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('course', 'CourseController');
        Route::get('/search/courses', [
            CourseController::class,
            'search'
        ])->name('course.search');
        Route::get('/search/specific-courses', [
            CourseController::class,
            'searchCoursesWithArray'
        ])->name('course.specific.search');
        Route::get('/{course}/faqs', [
            CourseController::class,
            'courseFaqs'
        ])->name('course.faqs');
    });
