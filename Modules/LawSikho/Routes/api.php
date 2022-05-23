<?php

use Modules\LawSikho\Http\Controllers\LawSikhoController;

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/add-student', [
            LawSikhoController::class,
            'add_student'
        ])->name('lawsikho.add_student');
    });