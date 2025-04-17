<?php

use Illuminate\Support\Facades\Route;
use Modules\Student\Http\Controllers\StudentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('students/{student}/bootcamps', [
            StudentController::class,
            'bootcamps'
        ])->name('students.bootcamps');

        Route::put('students/{student}/email/update', [
            StudentController::class,
            'updateEmail'
        ])->name('students.email.update');

        Route::get('/search/custom/students', [
            StudentController::class,
            'searchCustom'
        ])->name('students.custom.search');
        Route::get('/search/students', [
            StudentController::class,
            'search'
        ])->name('students.search');
        Route::get('/search/city', [
            StudentController::class,
            'searchCity'
        ])->name('students.city');

        Route::get('/search/specific-students', [
            StudentController::class,
            'searchStudentsWithArray'
        ])->name('students..specific.search');
        Route::get('/students/profile/{student}', [
            StudentController::class,
            'show_profile'
        ])->name('students.profile.show');

        Route::get('/students/enrollment-form-data/{student}', [
            StudentController::class,
            'show_enrollment_form_data'
        ])->name('students.enrollment-form-data');
        Route::get('/students/enrollments/{student}', [
            StudentController::class,
            'show_enrollments'
        ])->name('students.enrollments');
        Route::get('/students/enrollments/{enrollment}/assignments', [
            StudentController::class,
            'showStudentEnrollmentAssignments'
        ])->name('students.enrollments.assignments');
        Route::get('/students/package/{package}/enrollments/{student}', [
            StudentController::class,
            'show_package_enrollments'
        ])->name('students.package.enrollments');
        Route::get('/students/bootcamp/{bootcamp}/enrollments/{student}', [
            StudentController::class,
            'show_bootcamp_enrollments'
        ])->name('students.bootcamp.enrollments');
        Route::post('/students/search/index', [
            StudentController::class,
            'index'
        ])->name('students.filters.index');
        Route::post('/students/export', [
            StudentController::class,
            'export'
        ])->name('students.export');
        Route::post('/students/export-with-enrollment-form', [
            StudentController::class,
            'export_with_enrollment_form'
        ])->name('students.export-with-enrollment-form');

        Route::post('/students/international/books/export', [
            StudentController::class,
            'exportBooksForInternationalStudents'
        ])->name('students.international.books.export');

        Route::post('/students/activate', [
            StudentController::class,
            'activeStudent'
        ])->name('students.active');
        Route::post('/students/deactivate', [
            StudentController::class,
            'deactivateStudent'
        ])->name('students.deactive');
        Route::post('/students/count', [
            StudentController::class,
            'getStudentCounts'
        ])->name('students.count');
        Route::apiResource('students', 'StudentController');
        Route::get('students/dashboard/list', [
            StudentController::class,
            'studentsDashboardData'
        ])->name('students.dashboard.list');

        Route::get('students/login-from-admin/{student}', [
            StudentController::class,
            'loginAsStudent'
        ])->name('students.login-from-admin');

        Route::get('/students/{student_id}/activity', [
            StudentController::class,
            'activity'
        ])->name('students.activity');

        // get the availability of the student
        Route::get('/students/{student}/availability', [
            StudentController::class,
            'getStudentAvailability'
        ])->name('students.availability');
    });
