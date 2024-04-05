<?php

use Illuminate\Support\Facades\Route;
use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;
use Modules\StudentDashboard\Http\Controllers\StudentLmsController;



Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/student-topperlist-dashboard', [
            StudentDashboardController::class,
            'topperlist_logged_student'
        ])->name('student_topperlist.logged_in_user');
        Route::get('/student-topperlist-dashboard/{enrollment}', [
            StudentDashboardController::class,
            'topperlist'
        ])->name('student_topperlist');

        Route::get('/student-dashboard/get-latest-pending-assignments', [
            StudentDashboardController::class,
            'getLatestFivePendingAssignment'
        ])->name('student-dashboard.get-latest-pending-assignments');

        Route::get('/student-dashboard/get-latest-class/dashboard', [
            StudentDashboardController::class,
            'getLatestThreeClass'
        ])->name('student-dashboard.get-latest-class.dashboard');

        Route::get('/student-dashboard/get-courses-for-assignment-submission', [
            StudentDashboardController::class,
            'coursesForAssignmentSubmission'
        ])->name('student-dashboard.get-courses-for-assignment-submission');

        Route::get('/student-dashboard/get-courses-list-for-dropdown', [
            StudentDashboardController::class,
            'getCoursesListForDropdown'
        ])->name('student-dashboard.get-courses-list-for-dropdown');

        Route::get('/student-dashboard/nps-survey-data/{enrollment}', [
            StudentDashboardController::class,
            'getSurveyData'
        ])->name('student-dashboard.nps-survey-data');

        Route::get('/student-dashboard/get-package-name-with-course-count', [
            StudentDashboardController::class,
            'getPackageNameWithCourseCount'
        ])->name('student-dashboard.get-package-name-with-course-count');

        Route::get('/check-enrollment/{enrollment}', [
            StudentDashboardController::class,
            'check_enrollment'
        ])->name('check_enrollment');

        Route::post('/add-nps', [
            StudentDashboardController::class,
            'storeNPS'
        ])->name('storeNPS');
        Route::apiResource('student-dashboard', 'StudentDashboardController');
    });

Route::middleware(['auth:student', 'json.response', 'last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/student-dashboard/calendar', [StudentLmsController::class, 'getStudentCalendar'])
            ->name('studentCalendar');
        Route::get('/student-dashboard/today-classes', [StudentLmsController::class, 'getTodayClass'])
            ->name('todayClass');
        Route::get('/student-dashboard/class-updates', [StudentLmsController::class, 'getClassUpdate'])
            ->name('classUpdate');
        Route::get('/student-dashboard/announcements', [StudentLmsController::class, 'getStudentAnnouncements'])
            ->name('studentAnnouncements');
        Route::post('/student-dashboard/read-annouscement', [StudentLmsController::class, 'readStudentAnnouscement'])
            ->name('updateStatus');
        Route::get('/student-dashboard/unread-count', [StudentLmsController::class, 'getUnreadCount'])
            ->name('getCount');
        Route::get('/student-dashboard/student-enrollments', [StudentDashboardController::class, 'studentEnrollments'])
            ->name('student-dashboard.student-enrollments');
        Route::get('/student-dashboard/student-joureny-steps', [StudentDashboardController::class, 'studentJourneyStpes'])
            ->name('student-dashboard.student-joureny-stpes');
        Route::get('/join-class', [StudentLmsController::class, 'joinClass'])->name('join.class');
        Route::post('/read-announcement', [StudentLmsController::class, 'readAnnouncement'])
            ->name('announcement');
        Route::get('/internal-get-curl', [StudentLmsController::class, 'InternalCurlGetRequest'])
            ->name('Internal.get.curl');
        Route::post('/internal-post-curl', [StudentLmsController::class, 'InternalCurlPostRequest'])
            ->name('Internal.post.curl');
        Route::get('/student-dashboard/get-opportunities' , [StudentDashboardController::class, 'getOpportunities'])
        ->name('student-dashboard.get-opportunities');
        Route::patch('/student-dashboard/mark-completed/{stepId}' , [StudentDashboardController::class, 'markCompleted'])
        ->name('student-dashboard.mark-completed');
        Route::patch('/student-dashboard/add-update-feedback/{stepId}' , [StudentDashboardController::class, 'addUpdateFeedback'])
        ->name('student-dashboard.update-feedback');
        Route::patch('/student-dashboard/add-rating/{stepId}' , [StudentDashboardController::class, 'addRating'])
        ->name('student-dashboard.add-rating');
        Route::patch('/student-dashboard/mark-unCompleted/{stepId}' , [StudentDashboardController::class, 'markUnCompleted'])
        ->name('student-dashboard.mark-unCompleted');
        Route::patch('/student-dashboard/delete-feedback/{stepId}' , [StudentDashboardController::class, 'deleteFeedback'])
        ->name('student-dashboard.delete-feedback');
    });


