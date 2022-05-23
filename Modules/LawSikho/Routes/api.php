<?php

use Modules\LawSikho\Http\Controllers\LawSikhoController;

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/student-profile', [
            LawSikhoController::class,
            'index'
        ])->name('lawsikho.add_student');
    });