<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachCallScheduleController;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('pc-allocation/coach-select', [
            PerformanceCoachController::class,
            'coach_list'
        ])->name('performance_coach.coach_list');
        Route::get('/pc-master', [
            PerformanceCoachController::class,
            'coach_list_details'
        ])->name('performance_coach.coach_list_details');
        Route::post('pc-allocate', [
            PerformanceCoachController::class,
            'pc_allocate'
        ])->name('performance_coach.pc_allocate');
        Route::get('pc-dashboard/allocation', [
            PerformanceCoachController::class,
            'pc_dashboard_allocation'
        ]);
        Route::get('pc-dashboard/callSchedule/{callType}', [
            PerformanceCoachController::class,
            'pc_dashboard_call_schedule'
        ]);
        Route::patch('update-call/{callId}', [
            PerformanceCoachController::class,
            'update_call'
        ]);
        Route::get('pc-allocation', [
            PerformanceCoachController::class,
            'index'
        ]);
        Route::get('pc-details/{user}/allocation', [
            PerformanceCoachController::class,
            'show'
        ])->where('user', '[0-9]+');

        Route::get('pc-details/{user}/callSchedule', [
            PerformanceCoachCallScheduleController::class,
            'show'
        ])->where('user', '[0-9]+');
    });
