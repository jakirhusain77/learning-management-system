<?php

use Modules\NPS\Http\Controllers\NPSController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        

        Route::get('/nps/reasons', [ NPSController::class, 'getNPSFormReason'])->name('nps.reasons');
        Route::get('/nps/survey-data/{id}', [ NPSController::class, 'getSurveyData'])->name('nps.survey-data');

        Route::apiResource('nps', 'NPSController');
    });
