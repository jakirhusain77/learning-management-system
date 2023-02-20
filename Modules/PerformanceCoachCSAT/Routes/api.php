<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoachCSAT\Http\Controllers\PerformanceCoachCSATController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/evaluator-csat/export', [
            PerformanceCoachCSATController::class,
            'export'
        ])->name('evaluator-csat.export');
        Route::get('evaluator-csat/questions', [
            PerformanceCoachCSATController::class,
            'getCSATFormReason'
        ])->name('evaluator-csat.questions');
        Route::get('evaluator-csat-graph-index', [
            PerformanceCoachCSATController::class,
            'graph_index'
        ])->name('evaluator-csat.graph_index');
        Route::post('evaluator-csat/check-available', [
            PerformanceCoachCSATController::class,
            'checkAvailable'
        ])->name('evaluator-csat.check-available');
        Route::apiResource('evaluator-csat', 'PerformanceCoachCSATController');
    });
