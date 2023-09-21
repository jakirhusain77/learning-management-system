<?php

use Illuminate\Support\Facades\Route;
use Modules\CourseCategory\Http\Controllers\CourseCategoryController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/course-categories/export', [
            CourseCategoryController::class,
            'export'
        ]);
        Route::get('/search/course-categories', [
            CourseCategoryController::class,
            'search'
        ])->name('course-categories.search');

        Route::post('/course-categories/status/change', [
            CourseCategoryController::class,
            'changeStatus'
        ])->name('roles.status.change');

        Route::get('/search/specific-course-categories', [
            CourseCategoryController::class,
            'searchCourseCategoriesWithArray'
        ])->name('course-categories.specific.search');

        Route::post('/course-categories/transfer-to-other', [
            CourseCategoryController::class,
            'transferToOther'
        ])->name('course-categories.transfer-to-other');

        Route::get('/course-categories-for-package-creation', [
            CourseCategoryController::class,
            'listForPackageCreation'
        ])->name('course-categories.list-for-package-creation');

        Route::get('/course-categories/{courseCategory}/courses/performance', [
            CourseCategoryController::class,
            'coursesPerformance'
        ])->name('course-categories.courses.performance');

        Route::get(
            '/course-categories/{courseCategory}/courses/performance/total',
            [CourseCategoryController::class, 'coursesPerformanceTotal']
        )->name('course-categories.courses.performance.total');

        Route::apiResource('course-categories', 'CourseCategoryController');

        Route::get('/course-categories/{category_id}/activity', [
            CourseCategoryController::class,
            'activity'
        ])->name('course-categories.activity');
    });
