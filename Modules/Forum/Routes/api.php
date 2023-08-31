<?php

use Modules\Forum\Http\Controllers\ForumController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/forum/discussions/lists/{pageNum?}', [
            ForumController::class,
            'indexDiscussions'
        ])->name('forum.discussions.index');

        Route::get('/forum/discussions/search', [
            ForumController::class,
            'listSearchDiscussions'
        ])->name('forum.discussions.search');

        Route::post('/forum/auto-complete-search', [
            ForumController::class,
            'autoCompleteSearchDiscussions'
        ])->name('forum.auto-complete-search');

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

        Route::get('/forum/discussions/details/{id}', [
            ForumController::class,
            'showDiscussionDetails'
        ])->name('forum.discussions.details.show');

        Route::get('/forum/discussions/{id}', [
            ForumController::class,
            'showDiscussion'
        ])->name('forum.discussions.show');

        Route::post('/forum/discussions/update', [
            ForumController::class,
            'updateDiscussion'
        ])->name('forum.discussions.update');

        Route::get('/forum/discussions/delete/{id}', [
            ForumController::class,
            'destroyDiscussion'
        ])->name('forum.discussions.update');

        Route::post('/forum/discussions/comments', [
            ForumController::class,
            'storeComment'
        ])->name('forum.discussions.comments.store');

        Route::post('/forum/discussions/comments/drafts', [
            ForumController::class,
            'storeDraftComment'
        ])->name('forum.discussions.comments.drafts.store');

        Route::post('/forum/discussions/comments/update', [
            ForumController::class,
            'updateComment'
        ])->name('forum.discussions.comments.update');

        Route::post('/forum/discussions/comments/delete/{comment_id}', [
            ForumController::class,
            'destroyComment'
        ])->name('forum.discussions.comments.destroy');

        Route::post('/forum/discussions/bookmark', [
            ForumController::class,
            'indexBookmarkDiscussions'
        ])->name('forum.discussions.bookmark');

        Route::get('/forum/discussions/bookmarks/list', [
            ForumController::class,
            'listBookmarkedDiscussions'
        ])->name('forum.discussions.bookmarked.list');

        Route::get('/forum/user-discussions', [
            ForumController::class,
            'indexUserDiscussions'
        ])->name('forum.users.discussions.index');

        Route::get('/forum/users/me', [
            ForumController::class,
            'showMyProfile'
        ])->name('forum.users.me');

        Route::get('/forum/student/id', [
            ForumController::class,
            'showMyForumId'
        ])->name('forum.student.id');

        Route::get('/forum/users/my/activity', [
            ForumController::class,
            'showMyActivity'
        ])->name('forum.users.my.activity');

        Route::get('/forum/categories', [
            ForumController::class,
            'indexCategories'
        ])->name('forum.categories.index');

        Route::get('/forum/categories/{id}', [
            ForumController::class,
            'showCategory'
        ])->name('forum.categories.show');

        Route::get('/forum/categories/sub/{id}', [
            ForumController::class,
            'showSubCategories'
        ])->name('forum.categories.sub.index');

        Route::get('/forum/drafts', [
            ForumController::class,
            'indexDrafts'
        ])->name('forum.drafts.index');

        Route::get('/forum/drafts/{id}', [
            ForumController::class,
            'removeDrafts'
        ])->name('forum.drafts.destroy');

        Route::get('/forum/tags', [ForumController::class, 'indexTags'])->name(
            'forum.tags.index'
        );

        Route::get('/forum/tags/{id}', [
            ForumController::class,
            'showTag'
        ])->name('forum.tags.show');
        Route::post('/forum/category_id/get-by-name', [
            ForumController::class,
            'getIdOfCategoryByName'
        ])->name('forum.get_id_of_category_by_name');
        Route::get('/forum/discussion/{category_id}', [
            ForumController::class,
            'discussionByCategory'
        ])->name('form.get_discussion_by_category');
        Route::get('/forum/child_category', [
            ForumController::class,
            'childCategory'
        ])->name('forum.child_category');
        Route::get('/forum/bread_crumbs/{category_id}', [
            ForumController::class,
            'breadCrubms'
        ])->name('forum.bread_crumbs');
        Route::get('/forum/get_match_tags/{discussion_id}', [
            ForumController::class,
            'match_tags'
        ])->name('forum.match_tags');
        Route::get('/forum/get_tags_by_id/{discussion_id}', [
            ForumController::class,
            'getTagById'
        ])->name('forum.getTagById');
        Route::get('/forum/discussion-by-tag/{discussion_id}', [
            ForumController::class,
            'discussions'
        ])->name('forum.discussions_by_tag');

        Route::post('/forum/create-user/{username}/{pass}/{name}/{token}', [
            ForumController::class,
            'createUser'
        ])->name('forum.createUser');
    });

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::post('/draft/discussion', [
            ForumController::class,
            'draftDiscussionStore'
        ])->name('forum.discussions.drafts.store');
        Route::post('/discussion', [
            ForumController::class,
            'storeDiscussion'
        ])->name('discussions.store');
        Route::post('/discussion/{discussion_id}', [
            ForumController::class,
            'discussionUpdate'
        ])->name('discussions.update');
        Route::get('/discussion/{discussion_id}/details', [
            ForumController::class,
            'discussionDetails'
        ])->name('forum.discussions.details.show');
        Route::get('discussion/search', [
            ForumController::class,
            'discussionSearch'
        ])->name('discussions.search');

        Route::post('/discussion/{discussionId}/comment', [
            ForumController::class,
            'commentStore'
        ])->name('comments.store');
        Route::post('draft-comment/{discussion_id}', [
            ForumController::class,
            'draftCommentStore'
        ])->name('drafts.comments.store');
        Route::patch('draft-comment/{draftId}', [
            ForumController::class,
            'draftCommentUpdate'
        ])->name('drafts.comments.store');
        Route::delete('discussion/comment/{commentId}', [
            ForumController::class,
            'commentDelete'
        ])->name('comment.delete');

        Route::get('/draft', [ForumController::class, 'draft_list'])->name(
            'drafts.index'
        );
        Route::get('/draft/{draftId}/details', [
            ForumController::class,
            'draft_details'
        ])->name('draft.details');
        Route::delete('remove-draft/{draftId}', [
            ForumController::class,
            'draft_remove'
        ])->name('draft.remove');

        Route::get('/activity', [ForumController::class, 'showActivity'])->name(
            'activity'
        );
    });
