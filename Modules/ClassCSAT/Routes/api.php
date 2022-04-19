<?php

use Illuminate\Support\Facades\Route;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('class-csat-index', [
            ClassCSATController::class,
            'index'
        ])->name('class_csat.index');

    });
