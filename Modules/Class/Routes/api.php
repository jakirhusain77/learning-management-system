<?php

use Illuminate\Support\Facades\Route;
use Modules\Class\Http\Controllers\ClassController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {


        /** This is a dummy Api for testing purpose*/
        Route::post('/class/create-dummy', [
            ClassController::class,
            'dummyCreate'
        ])->name('class.create-dummy');


        Route::post('/class/{class}', [
            ClassController::class,
            'update'
        ])->name('class.update');
        Route::get('/class/export', [
            ClassController::class,
            'export'
        ])->name('class.export');

        Route::get('/class/get-zoom-user', [
            ClassController::class,
            'getZoomUser'
        ])->name('class.get-zoom-user');

        Route::get('/class/sync-zoom-user', [
            ClassController::class,
            'syncUser'
        ])->name('class.sync-zoom-user');

        Route::get('/class/get-occurrence-date/{class}', [
            ClassController::class,
            'getOccurrenceDate'
        ])->name('class.getOccurrenceDate');

        Route::get('/class/details/export/{class}', [
            ClassController::class,
            'exportDetails'
        ])->name('class.details.export');

        Route::apiResource('class', 'ClassController');
    });
