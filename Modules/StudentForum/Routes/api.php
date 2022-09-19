<?php

use Modules\StudentForum\Http\Controllers\StudentForumController;

Route::middleware(['auth:student', 'json.response'])
    ->prefix('student/v1')
    ->group(function () {
        Route::get('/discussion', [
            StudentForumController::class,
            'indexDiscussion'
        ])->name('student.forum.discussion.index');

        Route::get('/discussion/feature-discussion', [
            StudentForumController::class,
            'indexFeatureDiscussion'
        ])->name('student.forum.discussion.feature.index');
    });
