<?php

use Illuminate\Support\Facades\Route;
use Modules\Country\Http\Controllers\CountryController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/countries', [
            CountryController::class,
            'search'
        ])->name('countries.search');

        Route::apiResource('countries', 'CountryController');

    });
