<?php

use Illuminate\Support\Facades\Route;
use Modules\Course\Http\Controllers\CourseController;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\LawSikho\Http\Controllers\LawSikhoController;
use Modules\Student\Http\Controllers\StudentController;


Route::middleware(['json.response', 'log.third.party'])
    ->prefix('v1')
    ->group(function () {
        /** Student */
        Route::post('/add-student', [
            LawSikhoController::class,
            'add_student'
        ])->name('lawsikho.add_student');
        Route::post('/update-student-address', [
            LawSikhoController::class,
            'update_student_address'
        ])->name('lawsikho.update_student_address');
        Route::get('/get-student-address', [
            LawSikhoController::class,
            'get_student_address'
        ])->name('lawsikho.get_student_address');
        Route::get('/check-student', [
            LawSikhoController::class,
            'check_student'
        ])->name('lawsikho.check_student');
        Route::get('/check-lms', [
            LawSikhoController::class,
            'check_lms'
        ])->name('lawsikho.check_lms');
        Route::post('/update-lms', [
            LawSikhoController::class,
            'update_lms'
        ])->name('lawsikho.update_lms');
        Route::post('revoke-access', [
            LawSikhoController::class,
            'revoke_access'
        ])->name('revoke_access');
        Route::post('active-access', [
            LawSikhoController::class,
            'active_access'
        ])->name('active_access');

        /** Bootcamp */
        Route::post('bootcamp_from_lawsikho', [
            LawSikhoController::class,
            'bootcamp_from_lawsikho'
        ]);

        /** Course */
        Route::post('add-course', [CourseController::class, 'store'])->name(
            'lawsikho.add_course'
        );
        Route::post('course_update', [
            LawSikhoController::class,
            'update_course'
        ])->name('lawsikho.update_course');

        /** Course Batch */
        Route::get('course_batches', [
            LawSikhoController::class,
            'course_batches'
        ])->name('lawsikho.course_batches');
        Route::get('course_batch', [
            LawSikhoController::class,
            'course_batches'
        ])->name('lawsikho.course_batch');

        /** Course Category */
        Route::get('course-category', [
            LawSikhoController::class,
            'course_category'
        ])->name('lawsikho.course_category');
        Route::get('written-assignment-course', [
            LawSikhoController::class,
            'written_assignment_course'
        ])->name('lawsikho.written_assignment_course');
        Route::get('student-enrollment-check', [
            LawSikhoController::class,
            'check_if_student_filled_enrollment_form'
        ])->name('lawsikho.check_if_student_filled_enrollment_form');

        /** Store Enrollment */
        Route::post('single-course-enrollment', [
            EnrollmentController::class,
            'store_from_lawsikho'
        ])->name('lawsikho.single_course_enrollment');
        Route::post('bootcamp-course-enrollment', [
            EnrollmentController::class,
            'store_from_lawsikho'
        ])->name('lawsikho.bootcamp_course_enrollment');
        Route::post('bootcamp-course-enrollment-from-revenue', [
            EnrollmentController::class,
            'store_from_revenue'
        ])->name('lawsikho.bootcamp_course_enrollment');
        Route::post('package-enrollment-lawsikho', [
            EnrollmentController::class,
            'store_package_enrollment_from_lawsikho'
        ])->name('lawsikho.package_enrollment_lawsikho');

        /** Store Files */
        Route::post('store-photo', [
            LawSikhoController::class,
            'store_photo'
        ])->name('lawsikho.store_photo');
        Route::post('store-id-proof', [
            LawSikhoController::class,
            'store_id_proof'
        ])->name('lawsikho.store_id_proof');
        Route::post('store-cv', [LawSikhoController::class, 'store_cv'])->name(
            'lawsikho.store_cv'
        );

        /** Store Enrollment Form Data */
        Route::post('store-enrollment-form', [
            LawSikhoController::class,
            'store_enrollment_form'
        ])->name('lawsikho.store_enrollment_form');

        /** Generate Enrollment Code */
        Route::get('generate-enrollment-code', [
            LawSikhoController::class,
            'generate_enrollment_code'
        ])->name('lawsikho.generate_enrollment_code');

        Route::get('/lms', [
            LawSikhoController::class,
            'getStudentLmsId'
        ])->name('lawsikho.students.lms.show');

        Route::patch('/lms', [
            LawSikhoController::class,
            'updateStudentLmsId'
        ])->name('lawsikho.students.lms.update');

        Route::get('check-enrollment', [
            LawSikhoController::class,
            'check_enrollment'
        ])->name('lawsikho.check-enrollment');

        Route::get('check-lawsikho-student', [
            LawSikhoController::class,
            'showEnrollmentNames'
        ])->name('lawsikho.check-lawsikho-student');

        Route::get('all-enrollments', [
            LawSikhoController::class,
            'getAllEnrollmentNames'
        ])->name('lawsikho.all-enrollments');

        Route::get('/lawsikho/students-listing', [
            StudentController::class,
            'activeStudents'
        ])->name('students.Listing');
        
        Route::get('/lawsikho/student-details/{id}', [
            LawsikhoController::class,
            'studentDetails'
        ])->name('student.Details');
    });
