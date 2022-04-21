<?php

use Modules\Course\Http\Controllers\CourseController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/course/for/assignment-library', [
            CourseController::class,
            'courseIndexForAssignmentLibrary'
        ])->name('course.index-for-assignment-library');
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
        Route::post('/course/transfer-to-other', [
            CourseController::class,
            'transferToOther'
        ])->name('course.transfer-to-other');
        Route::apiResource('course', 'CourseController');
    });
