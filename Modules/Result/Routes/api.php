<?php

use Illuminate\Support\Facades\Route;
use Modules\Result\Http\Controllers\ResultController;

Route::prefix('v1')->group(function () {
    Route::get('/results/file/download/{result}', [
        ResultController::class,
        'downloadFile'
    ])->name('results.file.download');
});
Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('results', 'ResultController');
        Route::get('/results/export/csv', [
            ResultController::class,
            'export'
        ])->name('results.export.csv');
        Route::get('/results/download/zip', [
            ResultController::class,
            'download'
        ])->name('results.download.zip');

        Route::get('/results/get-evaluator-pending-details/{evaluator_id}', [
            ResultController::class,
            'getEvaluatorPendingDetails'
        ])->name('results.get-evaluator-pending-details');

        Route::get('/results/get-all-evaluator-details/{course}', [
            ResultController::class,
            'getAllEvaluatorDetails'
        ])->name('results.get-all-evaluator-details');

        Route::post('/results/assign-evaluator-single/{result_id}', [
            ResultController::class,
            'assignEvaluatorSingle'
        ])->name('results.assign-evaluator-single');

        Route::get('/results/add-featured-assignment/{result}', [
            ResultController::class,
            'addToFeatureList'
        ])->name('results.add-featured-assignment');

        Route::get('/results/remove-featured-assignment/{result}', [
            ResultController::class,
            'removeFromFeatureList'
        ])->name('results.remove-featured-assignment');

        Route::post('/results/assign-evaluator-round-robin', [
            ResultController::class,
            'assignEvaluatorRoundRobin'
        ])->name('results.assign-evaluator-round-robin');

        Route::get('/results/send-email/{result}', [
            ResultController::class,
            'sendMail'
        ])->name('results.send-email');

        Route::get('/results/{result}/activity', [
            ResultController::class,
            'activity'
        ])->name('results.activity');
    });
