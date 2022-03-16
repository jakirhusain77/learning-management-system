<?php

use Modules\Package\Http\Controllers\PackageController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('packages', 'PackageController');
        Route::get('/search/packages', [
            PackageController::class,
            'search'
        ])->name('packages.search');
    });
