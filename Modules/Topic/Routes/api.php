<?php

use Modules\Topic\Http\Controllers\TopicController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('topics', [TopicController::class, 'index'])->name(
            'topics.index'
        );
        Route::apiResource('topic-doc-details', 'TopicDocDetailsController');
    });
