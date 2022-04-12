<?php

use Modules\AssignmentTag\Http\Controllers\TagController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/tags', [TagController::class, 'search'])->name(
            'tags.search'
        );
        Route::apiResource('tags', 'TagController');
    });
