<?php

use Illuminate\Support\Facades\Route;
use Modules\Class\Http\Controllers\ClassController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/class/{class}', [
            ClassController::class,
            'update'
        ])->name('class.update');
        Route::apiResource('class', 'ClassController');
    });
