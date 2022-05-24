<?php

use Modules\Forum\Http\Controllers\ForumController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/forum/discussions', [
            ForumController::class,
            'indexDiscussion'
        ])->name('forum.discussions.index');

        Route::get('/forum/discussions/featured', [
            ForumController::class,
            'listFeatureDiscussions'
        ])->name('forum.discussions.featured.index');

        Route::put('/forum/discussions/{id}/bookmark', [
            ForumController::class,
            'bookmarkDiscussion'
        ])->name('forum.discussions.bookmark');

        Route::get('/forum/discussions/bookmarked', [
            ForumController::class,
            'listBookmarkedDiscussions'
        ])->name('forum.discussions.bookmarked.list');

        Route::get('/forum/users/me', [
            ForumController::class,
            'getMyProfile'
        ])->name('forum.users.me');

    });
