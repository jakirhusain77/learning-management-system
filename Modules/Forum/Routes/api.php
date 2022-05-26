<?php

use Modules\Forum\Http\Controllers\ForumController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/forum/discussions', [
            ForumController::class,
            'indexDiscussions'
        ])->name('forum.discussions.index');

        Route::get('/forum/discussions/featured', [
            ForumController::class,
            'indexFeatureDiscussions'
        ])->name('forum.discussions.featured.index');

        Route::post('/forum/discussions/drafts', [
            ForumController::class,
            'storeDraftDiscussion'
        ])->name('forum.discussions.drafts.store');

        Route::get('/forum/discussions/{id}/details', [
            ForumController::class,
            'showDiscussionDetails'
        ])->name('forum.discussions.details.show');

        Route::post('/forum/discussions/{id}/comments', [
            ForumController::class,
            'storeComment'
        ])->name('forum.discussions.comments.store');

        Route::post('/forum/discussions/{id}/comments/drafts', [
            ForumController::class,
            'storeDraftComment'
        ])->name('forum.discussions.comments.drafts.store');

        Route::patch('/forum/discussions/{id}/comments/{comment_id}', [
            ForumController::class,
            'updateComment'
        ])->name('forum.discussions.comments.update');

        Route::put('/forum/discussions/{id}/bookmark', [
            ForumController::class,
            'indexBookmarkDiscussions'
        ])->name('forum.discussions.bookmark');

        Route::get('/forum/discussions/bookmarked', [
            ForumController::class,
            'listBookmarkedDiscussions'
        ])->name('forum.discussions.bookmarked.list');

        Route::get('/forum/users/me', [
            ForumController::class,
            'showMyProfile'
        ])->name('forum.users.me');

        Route::get('/forum/users/my/activity', [
            ForumController::class,
            'showMyActivity'
        ])->name('forum.users.my.activity');
    });
