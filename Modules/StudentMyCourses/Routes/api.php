<?php

use Illuminate\Support\Facades\Route;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/filter/course', [
            StudentMyCoursesController::class,
            'courseListForFilter'
        ])->name('student.course.filter');

        /**
         * previous routes
         */

        Route::get('/student-my-courses/get-course-by-id/{enrollment}', [
            StudentMyCoursesController::class,
            'getCourseById'
        ])->name('student-my-courses.get-course-by-id');

        Route::get('/student-my-courses/get-course-name-by-id/{course}', [
            StudentMyCoursesController::class,
            'getCourseNameById'
        ])->name('student-my-courses.get-course-name-by-id');

        Route::get('/student-my-courses/reasons/{parent_id}', [
            StudentMyCoursesController::class,
            'getCSATFormReason'
        ])->name('student-my-courses.reasons');

        Route::get('/student-my-courses/evaluator-csat/reasons/{parent_id}', [
            StudentMyCoursesController::class,
            'getEvaluatorCSATFormReason'
        ])->name('student-my-courses.evaluator-csat.reasons');

        Route::get('/student-my-courses/get-course-criteria/{enrollment}', [
            StudentMyCoursesController::class,
            'getCourseCriteria'
        ])->name('student-my-courses.get-course-criteria');

        Route::get('/student-my-courses/get-all-enrollments', [
            StudentMyCoursesController::class,
            'getAllEnrollments'
        ])->name('student-my-courses.get-all-enrollments');

        Route::get('/student-my-courses/get-all-package-enrollments', [
            StudentMyCoursesController::class,
            'getEnrollmentRelatedToPackage'
        ])->name('student-my-courses.get-all-package-enrollments');

        Route::get('/student-my-courses/get-package-enrollments/{package_id}', [
            StudentMyCoursesController::class,
            'getPackageEnrollments'
        ])->name('student-my-courses.get-package-enrollments');

        Route::post('/student-my-courses/requestForCertificate', [
            StudentMyCoursesController::class,
            'requestForCertificate'
        ])->name('student-my-courses.requestForCertificate');

        Route::get('/student-my-courses/get-assignments/{enrollment}', [
            StudentMyCoursesController::class,
            'getAssignmentsRelatedToEnrollment'
        ])->name('student-my-courses.get-assignments');

        Route::get('/student-my-courses/get-result-preview/{assignment_id}', [
            StudentMyCoursesController::class,
            'getResultPreview'
        ])->name('student-my-courses.get-result-preview');

        Route::post(
            '/student-my-courses/submit-assignment/{studentAssignment}',
            [StudentMyCoursesController::class, 'submitAssignment']
        )->name('student-my-courses.submit-assignment');

        Route::post('/student-my-courses/add-video-rating', [
            StudentMyCoursesController::class,
            'addVideoRating'
        ])->name('student-my-courses.add-video-rating');

        Route::post('/student-my-courses/add-result-video-rating', [
            StudentMyCoursesController::class,
            'addResultVideoRating'
        ])->name('student-my-courses.add-result-video-rating');

        Route::apiResource('student-my-courses', 'StudentMyCoursesController');
    });

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('enrollments', [
            StudentMyCoursesController::class,
            'all_enrollments'
        ]);
        Route::get('enrollments/course', [
            StudentMyCoursesController::class,
            'get_all_enrollments'
        ]);
        Route::post('enrollments/submit-assignment/{studentAssignment}', [
            StudentMyCoursesController::class,
            'assignmentSubmit'
        ])->name('submit-assignment');
        Route::get('/enrollments/{enrollment}/assignments', [
            StudentMyCoursesController::class,
            'get_assignments_related_to_enrollment'
        ])->name('enrollments.assignments.enrollment');
        Route::post(
            'assignment/{student_assignment}/rate-note/{topicDocDetail}',
            [StudentMyCoursesController::class, 'rate_note']
        )->name('assignment.rate-note');
        Route::get('/enrollments/{enrollment}/get_question', [
            StudentMyCoursesController::class,
            'getQuestionRelatedToEnrollment'
        ])->name('enrollments.assignments.question');

        Route::post('/students/question_answer', [
            StudentMyCoursesController::class,
            'storeQuestionAnswer'
        ])->name('students.questionanswer');
    });
