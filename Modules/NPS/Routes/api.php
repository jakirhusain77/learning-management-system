<?php

use Modules\NPS\Http\Controllers\NPSController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        // Route::apiResource('nps', 'NPSController');

        Route::get('/nps/reasons', [ NPSController::class, 'getNPSFormReason'])->name('nps.reasons');
    });
