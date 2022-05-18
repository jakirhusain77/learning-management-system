<?php

use Illuminate\Support\Facades\Route;
use Modules\Evaluator\Http\Controllers\EvaluatorController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/evaluator/export', [
            EvaluatorController::class,
            'export'
        ])->name('evaluator.export');
        Route::apiResource('evaluator', 'EvaluatorController');
        Route::get('evaluator/results/dashboard/list', [
            EvaluatorController::class,
            'evaluatorsResultsDashboardData'
        ])->name('evaluator.results.dashboard.list');
    });
