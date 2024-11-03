<?php

use Modules\StudentAssignment\Http\Controllers\StudentAssignmentController;
use Illuminate\Support\Facades\Route;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/student-assignments/{student_assignment}/submit', [
            StudentAssignmentController::class,
            'submit'
        ])->name('student-assignments.submit');

        Route::post('/student-assignments/{student_assignment}/re-submit', [
            StudentAssignmentController::class,
            're_submit'
        ])->name('student-assignments.re-submit');

        Route::get(
            '/student-assignments/get-resubmit-data/{student_assignment_id}/{student_id}',
            [
                StudentAssignmentController::class,
                'getStudentAssignmentResubmissionList'
            ]
        )->name('student-assignments.resubmit-data');

        Route::post('/student-assignments/import', [
            StudentAssignmentController::class,
            'import'
        ])->name('student-assignments.import');
        Route::delete('/student-assignments/delete-multiple', [
            StudentAssignmentController::class,
            'destroyMultiple'
        ])->name('student-assignments.delete-multiple');
        Route::put('/student-assignments/update-multiple', [
            StudentAssignmentController::class,
            'updateMultiple'
        ])->name('student-assignments.update-multiple');
        Route::apiResource(
            'student-assignments',
            'StudentAssignmentController'
        );
        Route::get('/student-assignments/export/csv', [
            StudentAssignmentController::class,
            'export'
        ])->name('student-assignments.export.csv');
        
        Route::get('student-assignments/dashboard/list', [
            StudentAssignmentController::class,
            'studentAssignmentsDashboardData'
        ])->name('student-assignments.dashboard.list');

        Route::post('request-large-csv-set', [
            StudentAssignmentController::class,
            'bypass_large_csv_set'
        ])->name('bypass.large.csv.set');

        Route::get('/student-assignment/meta-data', [
            StudentAssignmentController::class,
            'getMetaData'   
        ])->name('student-assignments.medatData');

        Route::get('/student-assignments/{student_assignment_id}/activity', [
            StudentAssignmentController::class,
            'activity'
        ])->name('student_assignment.activity');
    });
