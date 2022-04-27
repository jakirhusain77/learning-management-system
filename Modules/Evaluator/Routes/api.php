<?php

use Illuminate\Support\Facades\Route;
use Modules\Evaluator\Http\Controllers\EvaluatorController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::get('search_filter', [
            EvaluatorController::class,
            'search_filter'
        ])->name('evaluator.search_filter');
        Route::get('/evaluator/export', [
            EvaluatorController::class,
            'export'
        ])->name('evaluator.export');
        Route::apiResource('evaluator', 'EvaluatorController');

    });
