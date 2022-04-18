<?php

use Modules\StudentUniversity\Http\Controllers\StudentUniversityController;

Route::middleware(['auth:sanctum', 'json.response'])
->prefix('v1')
->group(function () {
    Route::get('/search/universities', [
        StudentUniversityController::class,
        'search'
    ])->name('universities.search');

    Route::apiResource('universities', 'StudentUniversityController');

});