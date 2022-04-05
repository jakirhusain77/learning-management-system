<?php

use Modules\CourseFaq\Http\Controllers\CourseFaqController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/faqs/with-specific-course', [
            CourseFaqController::class,
            'searchSpecificCourseFaqs'
        ])->name('course-faqs.with-specific-course.search');
        Route::apiResource('course-faqs', 'CourseFaqController');
    });
