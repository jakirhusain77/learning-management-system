<?php

use Modules\Topic\Http\Controllers\TopicController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('topics', [TopicController::class, 'index'])->name(
            'topics.index'
        );
        Route::get('/search/topics', [TopicController::class, 'search'])->name(
            'topics.search'
        );
        Route::get('/search/specific-topics', [
            TopicController::class,
            'searchTopicsWithArray'
        ])->name('topic.specific.search');
        Route::apiResource('topic-doc-details', 'TopicDocDetailsController');
        Route::get('/topics/export',[TopicController::class,'export'])->name('topics.export');
    });
