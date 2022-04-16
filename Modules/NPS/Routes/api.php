<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Modules\NPS\Http\Controllers\NPSFormController;


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('npsform', [
            NPSFormController::class,
            'index'
        ])->name('nps.index');
        Route::get('graph-index', [
            NPSFormController::class,
            'graph_index'
        ])->name('nps.graph_index');
        Route::get('nps-search', [
            NPSFormController::class,
            'search'
        ])->name('nps.search');
    });