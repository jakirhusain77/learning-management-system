<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/coach-list', [
            PerformanceCoachController::class,
            'coach_list'
        ])->name('performance_coach.coach_list');
        Route::get('/coach-list-details', [
            PerformanceCoachController::class,
            'coach_list_details'
        ])->name('performance_coach.coach_list_details');
        Route::get('pc-allocation', [
            PerformanceCoachController::class,
            'index'
        ]);
    });
