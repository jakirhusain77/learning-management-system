<?php

use Modules\Forum\Http\Controllers\ForumController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/forum/discussions', [
            ForumController::class,
            'indexDiscussions'
        ])->name('forum.discussions.index');

        Route::post('/forum/discussions', [
            ForumController::class,
            'storeDiscussions'
        ])->name('forum.discussions.store');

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

        Route::get('/forum/discussions/{id}', [
            ForumController::class,
            'showDiscussion'
        ])->name('forum.discussions.show');

        Route::put('/forum/discussions/{id}', [
            ForumController::class,
            'updateDiscussion'
        ])->name('forum.discussions.update');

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

        Route::delete('/forum/discussions/comments/{comment_id}', [
            ForumController::class,
            'destroyComment'
        ])->name('forum.discussions.comments.destroy');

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

        Route::get('/forum/categories/{id}', [
            ForumController::class,
            'showCategory'
        ])->name('forum.categories.show');

        Route::get('/forum/drafts', [
            ForumController::class,
            'indexDrafts'
        ])->name('forum.drafts.index');

        Route::delete('/forum/drafts/{id}', [
            ForumController::class,
            'removeDrafts'
        ])->name('forum.drafts.destroy');

        Route::get('/forum/category_id/{category_name}', [
            ForumController::class,
            'getIdOfCategoryByName'
        ])->name('forum.get_id_of_category_by_name');
        Route::get('/forum/discussion/{category_id}', [
            ForumController::class,
            'discussionByCategory'
        ])->name('form.get_discussion_by_category');
        Route::get('/forum/child_category', [
            ForumController::class,
            'child_category'
        ])->name('forum.child_category');
        Route::get('/forum/bread_crumbs/{category_id}', [
            ForumController::class,
            'bread_crubms'
        ])->name('forum.bread_crumbs');
    });
