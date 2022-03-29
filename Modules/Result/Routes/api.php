<?php

use Modules\Result\Http\Controllers\ResultController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('results', 'ResultController');
        Route::get('/results/export/csv', [
            ResultController::class,
            'export'
        ])->name('results.export.csv');
    });
