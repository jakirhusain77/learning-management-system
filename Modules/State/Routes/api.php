<?php

use Modules\State\Http\Controllers\StateController;

Route::middleware(['auth:sanctum', 'json.response'])
->prefix('v1')
->group(function () {
    Route::get('/search/states', [
        StateController::class,
        'search'
    ])->name('states.search');

    Route::apiResource('states', 'StateController');

});