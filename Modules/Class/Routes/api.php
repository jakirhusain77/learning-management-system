<?php

use Illuminate\Support\Facades\Route;
use Modules\Class\Http\Controllers\ClassController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/class/index/participants-count', [
            ClassController::class,
            'indexMetaParticipantsCount'
        ])->name('class.index.counts');

        Route::get('/class/{class_occurrance_date}/manual-sync', [
            ClassController::class,
            'manualSync'
        ])->name('class.manual-sync');

        Route::post('/class/{class}', [ClassController::class, 'update'])->name(
            'class.update'
        );
        Route::get('/class/export', [ClassController::class, 'export'])->name(
            'class.export'
        );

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
        Route::get('/search/specific-class', [
            ClassController::class,
            'searchClassesWithArray'
        ])->name('class.specific.search');

        Route::apiResource('class', 'ClassController');
    });
