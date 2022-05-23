<?php

use Modules\Forum\Http\Controllers\ForumController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/forum/users', [ForumController::class, 'getUser'])->name(
            'forum.users'
        );
    });
