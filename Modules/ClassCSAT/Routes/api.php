<?php

use Illuminate\Support\Facades\Route;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        
       
        Route::get('class-csat-questions', [
            ClassCSATController::class,
            'questions'
        ])->name('class-csat.questions');

        Route::get('class-csat-graph-index', [
            ClassCSATController::class,
            'graph_index'
        ])->name('class-csat.graph_index');

        Route::post('class-csat/check-available', [
            ClassCSATController::class,
            'checkAvailable'
        ])->name('class-csat.check-available');

        Route::post('class-csat/export', [
            ClassCSATController::class,
            'export'
        ])->name('class-csat.export');

        Route::get('class-list', [
            ClassCSATController::class,
            'class_list'
        ])->name('class-csat.class-list');

        Route::apiResource('class-csat', 'ClassCSATController');
    });
