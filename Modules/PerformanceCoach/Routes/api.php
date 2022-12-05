<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('pc-allocation', [
            PerformanceCoachController::class,
            'index'
        ]);
    });
