<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Modules\NPS\Http\Controllers\NPSController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/val', [
            NPSController::class,
            'index'
        ])->name('nps.index');
    });