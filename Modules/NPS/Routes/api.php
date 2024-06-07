<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Modules\NPS\Http\Controllers\NPSController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('graph-index', [
            NPSController::class,
            'graph_index1'
        ])->name('nps.graph_index');
        Route::get('/nps/reasons', [ NPSController::class, 'getNPSFormReason'])->name('nps.reasons');
        Route::get('/search/specific-nps-reason', [
            NPSController::class,
            'searchNPSReasonsWithArray'
        ])->name('course.specific.nps-search');
        Route::get('/nps/exports', [ NPSController::class, 'export'])->name('nps.exports');
        Route::get('/nps/survey-data/{id}', [ NPSController::class, 'getSurveyData'])->name('nps.survey-data');

        // Route::apiResource('nps', 'NPSController');

        Route::get('nps', [NPSController::class, 'index1'])->name('nps.index1');


        Route::get('/nps-filter-options' , [NPSController::class, 'searchNPSReasons'])->name('nps.options');

        Route::get('/nps-filter-search' , [NPSController::class, 'searchOptions'])->name('search.options');

        Route::get('/search/nps-type-filter' , [NPSController::class, 'npsTypeFilter'])->name('nps.type.filter');

        Route::get('/search/specific-nps-type-filter' , [NPSController::class, 'searchnpsTypeFilter'])->name('search.nps.type.filter');

        // NPS Dashboard api routes

        Route::get('nps/dashboard', [
            NPSController::class,
            'graph_index'
        ])->name('nps.dashboard');

        Route::get('/nps-charts/{value}', [NPSController::class, 'npsReports'])->name('nps.reports');

        Route::get('/nps/bootcamps', [NPSController::class, 'npsBootcampData'])->name('nps.bootcamps');

        Route::get('/nps/library', [NPSController::class, 'npsPackageData'])->name('nps.packages');

        Route::get('/nps/courses', [NPSController::class, 'npsCoureseData'])->name('nps.courses'); 

        Route::get('/nps/method-calls', [NPSController::class, 'npsMethodCalls'])->name('nps.method-calls');
    });

    Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v2')
    ->group(function () {
        Route::get('graph-index', [
            NPSController::class,
            'graph_index'
        ])->name('nps.graph_index');
        Route::get('/nps/reasons', [ NPSController::class, 'getNPSFormReason'])->name('nps.reasons');
        Route::get('/search/specific-nps-reason', [
            NPSController::class,
            'searchNPSReasonsWithArray'
        ])->name('course.specific.nps-search');
        Route::get('/nps/exports', [ NPSController::class, 'export'])->name('nps.exports');
        Route::get('/nps/survey-data/{id}', [ NPSController::class, 'getSurveyData'])->name('nps.survey-data');

        Route::apiResource('nps', 'NPSController');

        Route::get('/nps-filter-options' , [NPSController::class, 'searchNPSReasons'])->name('nps.options');

        Route::get('/nps-filter-search' , [NPSController::class, 'searchOptions'])->name('search.options');

        Route::get('/search/nps-type-filter' , [NPSController::class, 'npsTypeFilter'])->name('nps.type.filter');

        Route::get('/search/specific-nps-type-filter' , [NPSController::class, 'searchnpsTypeFilter'])->name('search.nps.type.filter');


        // Route::get('/nps-options/{value}', [NPSController::class, 'npsReports'])->name('nps.reports');

        
    });
