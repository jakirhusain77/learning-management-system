<?php

use Illuminate\Support\Facades\Route;
use Modules\AssignmentSendingLog\Http\Controllers\AssignmentSendingLogController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::get('/assignment-log/get-student-list/{assignment_log_id}', [
            AssignmentSendingLogController::class,
            'getStudentList'
        ])->name('assignment-log.get-student-list');
        Route::apiResource('assignment-log', 'AssignmentSendingLogController');
    });
