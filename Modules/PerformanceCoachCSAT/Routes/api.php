<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoachCSAT\Http\Controllers\PerformanceCoachCSATController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/pc-csat/export', [
            PerformanceCoachCSATController::class,
            'export'
        ])->name('pc-csat.export');
        Route::get('pc-csat/questions', [
            PerformanceCoachCSATController::class,
            'getCSATFormReason'
        ])->name('pc-csat.questions');
        Route::get('pc-csat-graph-index', [
            PerformanceCoachCSATController::class,
            'graph_index'
        ])->name('pc-csat.graph_index');
        Route::post('pc-csat/check-available', [
            PerformanceCoachCSATController::class,
            'checkAvailable'
        ])->name('pc-csat.check-available');
        Route::apiResource('pc-csat', 'PerformanceCoachCSATController');
    });
