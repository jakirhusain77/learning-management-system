<?php

use Illuminate\Support\Facades\Route;
use Modules\Course\Http\Controllers\BootcampCourseController;
use Modules\Course\Http\Controllers\CourseController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/course/{course}/batches/performance', [
            CourseController::class,
            'batchesPerformance'
        ])->name('course.batches.performance');
        Route::get('/course/{course}/batches/performance/total', [
            CourseController::class,
            'batchesPerformanceTotal'
        ])->name('course.batches.performance.total');
        Route::get('/course/for/assignment-library', [
            CourseController::class,
            'courseIndexForAssignmentLibrary'
        ])->name('course.index-for-assignment-library');
        Route::get('/course/{course}/mentors', [
            CourseController::class,
            'courseMentors'
        ])->name('course.mentors.index');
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
        Route::get('courses/except_bootcamp', [
            CourseController::class, 'courses_except_bootcamp'
        ]);
        Route::post('/bootcamp-course', [
            BootcampCourseController::class,
            'store'
        ])->name('bootcamp-course.store');
        Route::put('/bootcamp-course/{course}', [
            BootcampCourseController::class,
            'update'
        ])->name('bootcamp-course.update');

        Route::post('/bootcamp-course/status/change', [
            BootcampCourseController::class,
            'changeStatus'
        ])->name('bootcamp-course.change.status');

        Route::get('/bootcamp-course/{course}/logs', [
            BootcampCourseController::class,
            'activityLogs'
        ])->name('bootcamp-course.logs');

        Route::get('/bootcamp-course', [
            BootcampCourseController::class,
            'index'
        ])->name('bootcamp-course.index');

        Route::get('/bootcamp-course/export', [
            BootcampCourseController::class,
            'exportBootcampCourse'
        ])->name('bootcamp-course.export');

        Route::get('courses/student-assignments/dashboard/list', [
            CourseController::class,
            'courseStudentAssignmentsDashboardData'
        ])->name('course.student-assignments.dashboard.list');

        Route::get('/courses/export', [
            CourseController::class,
            'export'
        ]);

        Route::get('/courses/assignment-library/export', [
            CourseController::class,
            'exportAssignmentLibrary'
        ]);

        Route::get('/courses/{course_id}/activity', [
            CourseController::class,
            'activity'
        ])->name('courses.activity');
    });
