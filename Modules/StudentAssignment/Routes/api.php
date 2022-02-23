<?php
Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource(
            'student-assignments',
            'StudentAssignmentController'
        );
    });
