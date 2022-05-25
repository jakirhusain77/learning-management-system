<?php

use Modules\Course\Http\Controllers\CourseController;
use Modules\LawSikho\Http\Controllers\LawSikhoController;

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        /** Student */
        Route::post('/add-student', [
            LawSikhoController::class,
            'add_student'
        ])->name('lawsikho.add_student');

        /** Course */
        Route::post('add-course', [
           CourseController::class,
            'store'
        ])->name('lawsikho.add_course');
        Route::put('course_update/{course}', [
            CourseController::class,
             'update'
         ])->name('lawsikho.update_course');

         /** Course Category */
         Route::get('course-category', [
             LawSikhoController::class,
             'course_category'
         ])->name('lawsikho.course_category');
         Route::get('written-assignment-course', [
             LawSikhoController::class,
             'written_assignment_course'
         ])->name('lawsikho.written_assignment_course');
         Route::get('student-enrollment/{student}', [
             LawSikhoController::class,
             'check_if_student_filled_enrollment_form'
         ])->name('lawsikho.check_if_student_filled_enrollment_form');
    });