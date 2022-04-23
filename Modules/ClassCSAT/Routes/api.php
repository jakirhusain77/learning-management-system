<?php

use Illuminate\Support\Facades\Route;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
        Route::apiResource('class-csat', 'ClassCSATController');
        Route::get('class-csat-questions', [
            ClassCSATController::class,
            'questions'
        ])->name('class-csat.questions');
        Route::get('class-csat-graph-index', [
            ClassCSATController::class,
            'graph_index'
        ])->name('class-csat.graph_index');

    });
