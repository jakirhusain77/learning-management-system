<?php

use Illuminate\Support\Facades\Route;
use Modules\EvaluatorCSAT\Http\Controllers\EvaluatorCSATController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/evaluator-csat/export', [
            EvaluatorCSATController::class,
            'export'
        ])->name('evaluator-csat.export');
        Route::get('evaluator-csat/questions', [
            EvaluatorCSATController::class,
            'getCSATFormReason'
        ])->name('evaluator-csat.questions');
        Route::get('evaluator-csat-graph-index', [
            EvaluatorCSATController::class,
            'graph_index'
        ])->name('evaluator-csat.graph_index');
        Route::post('evaluator-csat/check-available', [
            EvaluatorCSATController::class,
            'checkAvailable'
        ])->name('evaluator-csat.check-available');
        Route::apiResource('evaluator-csat', 'EvaluatorCSATController');

    });
