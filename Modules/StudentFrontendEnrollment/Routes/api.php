<?php

use Illuminate\Support\Facades\Route;
use Modules\AssignmentCSAT\Http\Controllers\AssignmentCSATController as ControllersAssignmentCSATController;
use Modules\StudentFrontendEnrollment\Http\Controllers\AssignmentCSATController;
use Modules\StudentFrontendEnrollment\Http\Controllers\ClassCSATController;
use Modules\StudentFrontendEnrollment\Http\Controllers\EvaluatorCSATController;
use Modules\StudentFrontendEnrollment\Http\Controllers\FiltersController;
use Modules\StudentFrontendEnrollment\Http\Controllers\NotificationController;
use Modules\StudentFrontendEnrollment\Http\Controllers\NPSController;
use Modules\StudentFrontendEnrollment\Http\Controllers\PerformanceCoachCSATController;
use Modules\StudentFrontendEnrollment\Http\Controllers\StudentFrontendEnrollmentController;
use Modules\StudentFrontendEnrollment\Http\Controllers\TaskController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/package', [
            StudentFrontendEnrollmentController::class,
            'enrollmentPackageNames'
        ])->name('student.enrollment.package.name');

        Route::get('/package/{package:id}/enrollments', [
            StudentFrontendEnrollmentController::class,
            'packageEnrollments'
        ])->name('student.package.enrollments');

        Route::get('/bootcamp/{id}/enrollments', [
            StudentFrontendEnrollmentController::class,
            'bootcampEnrollments'
        ])->name('student.bootcamp.enrollments');

        Route::get('/bootcamp', [
            StudentFrontendEnrollmentController::class,
            'enrollmentBootcampNames'
        ])->name('student.enrollment.bootcamp.name');

        Route::get('/enrollments/{enrollment}/task', [
            StudentFrontendEnrollmentController::class,
            'enrollmentTasks'
        ])->name('student.enrollment.tasks.index');

        Route::post('/enrollment/{enrollment}/request-for-certificate', [
            StudentFrontendEnrollmentController::class,
            'enrollmentRequestForCertificate'
        ])
            ->name('student.enrollment.request.certificate')
            ->where('enrollment', '[0-9]+');

        /**
         * previous routes
         */
        Route::get('/course-faqs-student/{course_id}', [
            StudentFrontendEnrollmentController::class,
            'course_faqs'
        ])->name('course_faqs');
        Route::get('/topper-list-student/{course}/{batch}', [
            StudentFrontendEnrollmentController::class,
            'topper_list'
        ])->name('topper_list');
        Route::get('/result-listing/{enrollment}', [
            StudentFrontendEnrollmentController::class,
            'result_listing'
        ])->name('result_listing');
        Route::post('/submit-evaluation', [
            StudentFrontendEnrollmentController::class,
            'submit_evaluation'
        ])->name('submit_evaluation');

        Route::get('students/tasks/{course_id}/{batch_id}', [
            TaskController::class,
            'index'
        ])->name('students.enrollment.tasks.index');
        Route::get('/student/projects/{project}/tasks/{id}', [
            TaskController::class,
            'show'
        ])->name('student.projects.tasks.show');
        Route::post('student/projects/{project}/tasks/{id}', [
            TaskController::class,
            'update'
        ])->name('student.projects.tasks.attachment.update');

        Route::post('/student/projects/{project}/tasks/{id}/change-column', [
            TaskController::class,
            'changeTaskColumn'
        ])->name('student.tasks.change-column');

        Route::get('student/projects/{project}/tasks/{id}/comments', [
            TaskController::class,
            'indexComment'
        ])->name('student.tasks.comments.index');

        Route::post('/student/projects/{project}/tasks/{id}/comments', [
            TaskController::class,
            'storeComment'
        ])->name('student.tasks.comments.store');

        // Class CSAT

        Route::get('/class-csat/{classCode}', [
            ClassCSATController::class,
            'classCSATFormReason'
        ])->name('student.class-csat.questions');

        Route::post('/class-csat/{classCode}/submit', [
            ClassCSATController::class,
            'submit'
        ])->name('student.class-csat.submit');

        /**
         * Previous Routes
         */
        Route::get('/check-eligibility-class-csat/{class_occurance_date_id}', [
            ClassCSATController::class,
            'check_eligibilty'
        ]);
        Route::get('/student/class-csat-questions/{parent_id}', [
            ClassCSATController::class,
            'questions'
        ])->name('class-csat.questions');
        Route::post('/submit-class-csat', [
            ClassCSATController::class,
            'submit_class_csat'
        ])->name('submit_evaluation');

        // Assignment CSAT
        Route::get('/assignment-csat/{student_assignment}', [
            ControllersAssignmentCSATController::class,
            'getAssignmentCSATFormReason'
        ])
            ->name('student.assignment-csat.questions')
            ->where('student_assignment', '[0-9]+');

        Route::post('/assignment-csat/{student_assignment}/submit', [
            AssignmentCSATController::class,
            'submit'
        ])
            ->name('student.assignment-csat.submit')
            ->where('student_assignment', '[0-9]+');

        /**
         * Previous routes
         */
        Route::get('/student/assignment-csat-questions', [
            ControllersAssignmentCSATController::class,
            'getCSATFormReason'
        ])->name('assignment-csat.questions');
        Route::post('/submit-assignment-csat', [
            AssignmentCSATController::class,
            'submit_assignment_csat'
        ])->name('assignment.submit_evaluation');

        Route::get('/student/getcalendy/{course}', [
            StudentFrontendEnrollmentController::class,
            'getcalendy'
        ])->name('student.getcalendy');

        Route::get('/student/getStudentCourseBatch', [
            StudentFrontendEnrollmentController::class,
            'getStudentCourseBatch'
        ])->name('student.getStudentCourseBatch');

        // Evaluator CSAT
        Route::get('/evaluation-csat/{result}', [
            EvaluatorCSATController::class,
            'evaluatorCSATFormReason'
        ])
            ->name('student.evaluation-csat.questions')
            ->where('result', '[0-9]+');

        Route::post('/evaluation-csat/{result}/submit', [
            EvaluatorCSATController::class,
            'submit'
        ])
            ->name('student.evaluation-csat.submit')
            ->where('result', '[0-9]+');

        // NPS
        Route::get('/nps/{enrollment}', [NPSController::class, 'show'])
            ->name('student.nps.show')
            ->where('enrollment', '[0-9]+');

        Route::post('/nps/{enrollment}/submit', [
            NPSController::class,
            'submit'
        ])
            ->name('student.nps.submit')
            ->where('enrollment', '[0-9]+');

        // PC CSAT
        Route::get('/call-csat/{pc_call_schedule_id}', [
            PerformanceCoachCSATController::class,
            'performanceCoachCSATFormReason'
        ])
            ->name('student.pc-csat.questions')
            ->where('callId', '[0-9]+');

        Route::post('/call-csat/{pc_call_schedule_id}/submit', [
            PerformanceCoachCSATController::class,
            'submit'
        ])
            ->name('student.pc-csat.submit')
            ->where('callId', '[0-9]+');

        /**
         * Previous routes
         */
        Route::get('/student/nps-questions', [
            NPSController::class,
            'getNPSReason'
        ])->name('nps.questions');
        Route::post('submit-nps', [NPSController::class, 'submit_nps'])->name(
            'nps.submit'
        );

        // Notification
        Route::get('/notification', [
            NotificationController::class,
            'index'
        ])->name('student.notification.index');

        Route::get('/notification/{notificationUser}/details', [
            NotificationController::class,
            'show'
        ])
            ->name('student.notification.show')
            ->where('notificationUser', '[0-9]+');

        Route::post('/notification/{notificationUser}/comment', [
            NotificationController::class,
            'storeComment'
        ])
            ->name('student.notification.comment.store')
            ->where('notificationUser', '[0-9]+');

        Route::get('/notification/bell', [
            NotificationController::class,
            'bell'
        ])->name('student.notification.bell');

        Route::post('/notification/all/read', [
            NotificationController::class,
            'readAll'
        ])->name('student.notification.read.all');

        /**
         * Previous routes
         */
        Route::get('student/notification/latest_five', [
            NotificationController::class,
            'latest_five'
        ])->name('notification.latest_five');
        Route::get('student/notification', [
            NotificationController::class,
            'index'
        ])->name('notification.index');

        //filter APIs
        Route::get('/filter/package', [
            FiltersController::class,
            'package'
        ])->name('student.package.filter');

        Route::post('/student/token_save', [
            StudentFrontendEnrollmentController::class,
            'saveStudentToken'
        ])->name('students.token_save');

        Route::post('/student/campaign_stat', [
            StudentFrontendEnrollmentController::class,
            'updateCampaignStat'
        ])->name('students.campaign_stat');

    });

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/enrollments/{enrollment}/faq', [
            StudentFrontendEnrollmentController::class,
            'enrollment_faqs'
        ])->name('enrollment_faqs');
        Route::get('/enrollments/{enrollment}/toppers', [
            StudentFrontendEnrollmentController::class,
            'toppers_list'
        ])->name('toppers_list');
        Route::get('/enrollments/{enrollment}/results', [
            StudentFrontendEnrollmentController::class,
            'enrollment_result'
        ])->name('enrollment_result');
        Route::get('/task/{taskId}/details', [
            TaskController::class,
            'show_task'
        ])->name('student.projects.tasks.show');
        Route::post('/task/{taskId}/comment', [
            TaskController::class,
            'add_task_comment_student'
        ])->name('student.projects.tasks.show');
        Route::get('filter/project/{course}', [
            TaskController::class,
            'getProjectByCourse'
        ]);
        Route::post('/task/{task}/column-change', [
            TaskController::class,
            'taskColumnChange'
        ])->name('student.change-task-column');
        Route::get('/enrollments/{enrollment}/calendy', [
            StudentFrontendEnrollmentController::class,
            'getcalendyData'
        ])->name('student.getcalendyData');
        Route::get('/enrollments/{enrollment}/progress-status', [
            StudentFrontendEnrollmentController::class,
            'progress_status'
        ])->name('student.progress-status');
    });

Route::middleware(['json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/task/{fileId}/download_attachment', [
            TaskController::class,
            'download_attachment'
        ])->name('student.projects.tasks.download_attachment');
    });

    // This is version 2 for NPS Routes
Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v2')
    ->group(function () {
        Route::get('/nps-questions', [NPSController::class, 'checkNpsDue'])
        ->name('student.nps.show')
        ->where('enrollment', '[0-9]+');

       Route::post('/nps/submit', [
            NPSController::class,
                    'submitNps'
       ]);
});