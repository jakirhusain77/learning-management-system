<?php

use Illuminate\Support\Facades\Route;
use Modules\Evaluator\Http\Controllers\EvaluatorController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::apiResource('evaluator', 'EvaluatorController');

    });
