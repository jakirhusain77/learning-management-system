<?php

use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::apiResource('student-dashboard', 'StudentDashboardController');
    });
