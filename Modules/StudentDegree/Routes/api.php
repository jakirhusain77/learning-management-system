<?php

use Modules\StudentDegree\Http\Controllers\StudentDegreeController;

Route::middleware(['auth:sanctum', 'json.response'])
->prefix('v1')
->group(function () {
    Route::get('/search/degrees', [
        StudentDegreeController::class,
        'search'
    ])->name('degrees.search');

    Route::apiResource('degrees', 'StudentDegreeController');

});