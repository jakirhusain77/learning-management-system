<?php

use Modules\StudentForum\Http\Controllers\StudentForumController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/discussions', [
            StudentForumController::class,
            'indexDiscussion'
        ])->name('student.forum.discussion.index');

        Route::post('/draft-discussion', [
            StudentForumController::class,
            'storeDraftDiscussion'
        ])->name('student.forum.discussion.draft.store');

        Route::patch('/draft-discussion/{draftId}', [
            StudentForumController::class,
            'updateDraftDiscussion'
        ])->name('student.forum.discussion.draft.update');

        Route::get('/bookmark', [
            StudentForumController::class,
            'indexBookmarkedDiscussions'
        ])->name('student.forum.discussion.bookmarked.index');

        Route::get('/recursive-category', [
            StudentForumController::class,
            'recursiveCategory'
        ])->name('student.forum.discussion.category.recursive.index');

        Route::get('/discussion/tags', [
            StudentForumController::class,
            'indexDiscussionsTags'
        ])->name('student.forum.discussion.tags.index');

        Route::get('/discussion/feature-discussion', [
            StudentForumController::class,
            'indexFeatureDiscussion'
        ])->name('student.forum.discussion.feature.index');

        Route::get('/discussion/my-discussion', [
            StudentForumController::class,
            'indexStudentDiscussion'
        ])->name('student.forum.my.discussion.index');

        Route::delete('/discussion/{discussionId}/remove-discussion', [
            StudentForumController::class,
            'removeDiscussion'
        ])->name('student.forum.discussion.destroy');

        Route::get('/discussion/category', [
            StudentForumController::class,
            'indexCategory'
        ])->name('student.forum.category.index');

        Route::get('/category-bread-crumbs', [
            StudentForumController::class,
            'indexBreadCrumbs'
        ])->name('student.forum.category.index');

        Route::patch('/discussion/{discussionId}/bookmark', [
            StudentForumController::class,
            'storeDiscussionBookmark'
        ])->name('student.forum.discussion.bookmark.store');

        Route::patch('/discussion/{discussionId}/comment/{commentId}', [
            StudentForumController::class,
            'updateDiscussionComment'
        ])->name('student.forum.discussion.comment.update');

        Route::get('/discussion/users', [
            StudentForumController::class,
            'discussionUsers'
        ])->name('student.forum.discussion.users.index');

        Route::patch('/discussion/{discussionId}', [
            StudentForumController::class,
            'updateDiscussion'
        ])->name('student.forum.discussion.update');
    });
