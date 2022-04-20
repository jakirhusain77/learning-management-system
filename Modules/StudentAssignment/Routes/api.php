<?php

use Modules\StudentAssignment\Http\Controllers\StudentAssignmentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/student-assignments/import', [
            StudentAssignmentController::class,
            'import'
        ])->name('student-assignments.import');
        Route::delete('/student-assignments/delete-multiple', [
            StudentAssignmentController::class,
            'destroyMultiple'
        ])->name('student-assignments.delete-multiple');
        Route::apiResource(
            'student-assignments',
            'StudentAssignmentController'
        );
        Route::get('/student-assignments/export/csv', [
            StudentAssignmentController::class,
            'export'
        ])->name('student-assignments.export.csv');
    });
