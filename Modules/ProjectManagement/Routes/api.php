<?php

use Modules\ProjectManagement\Http\Controllers\ProjectManagementController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('projects', 'ProjectManagementController');
    });
