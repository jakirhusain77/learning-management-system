<?php

use Illuminate\Support\Facades\Route;
use Modules\AssignmentCSAT\Http\Controllers\AssignmentCSATController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        // Route::get('/assignment-csat/graph-index', [
        //     AssignmentCSATController::class,
        //     'graph_index'
        // ])->name('assignment-csat.graph_index');
        // Route::get('/assignment-csat/reasons', [
        //     AssignmentCSATController::class,
        //     'getCSATFormReason'
        // ])->name('assignment-csat.reasons');
        // Route::get('/assignment-csat/export', [
        //     AssignmentCSATController::class,
        //     'export'
        // ])->name('assignment-csat.export');
        // Route::post('/assignment-csat/check-available', [
        //     AssignmentCSATController::class,
        //     'checkAvailable'
        // ])->name('assignment-csat.check-available');
        Route::apiResource('assignment-log', 'AssignmentSendingLogController');
    });
