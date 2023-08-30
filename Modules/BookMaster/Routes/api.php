<?php

use Illuminate\Support\Facades\Route;
use Modules\BookMaster\Http\Controllers\BookMasterController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/book_master/search', [
            BookMasterController::class,
            'search'
        ]);

        Route::get('/book_master/export', [
            BookMasterController::class,
            'export'
        ]);
        Route::apiResource('book_master', 'BookMasterController');
    });
