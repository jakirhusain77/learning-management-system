<?php

use Illuminate\Support\Facades\Route;
use Modules\JobRole\Http\Controllers\JobRoleController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/job-roles', [
            JobRoleController::class,
            'search'
        ])->name('job-roles.search');
    });
