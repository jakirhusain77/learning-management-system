<?php

use Modules\InternalNotes\Http\Controllers\InternalNotesController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('internal_notes', 'InternalNotesController');
    });
