<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Modules\NPS\Http\Controllers\NPSController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('graph-index', [
            NPSController::class,
            'graph_index'
        ])->name('nps.graph_index');
        // Route::get('nps-search', [
        //     NPSController::class,
        //     'search'
        // ])->name('nps.search');
        Route::get('/nps/reasons', [ NPSController::class, 'getNPSFormReason'])->name('nps.reasons');
        Route::get('/nps/exports', [ NPSController::class, 'export'])->name('nps.exports');
        Route::get('/nps/survey-data/{id}', [ NPSController::class, 'getSurveyData'])->name('nps.survey-data');

        Route::apiResource('nps', 'NPSController');
    });
