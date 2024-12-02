<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\User\Http\Controllers\UserController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/user/permissions', [
            UserController::class,
            'permissions'
        ])->name('permissions.user.index');

        Route::post('/users/status/change', [
            UserController::class,
            'changeStatus'
        ])->name('user.status.change');

        Route::get('/users/{user}/activity', [
            UserController::class,
            'activity'
        ])->name('users.activity');
        Route::get('/search/users', [UserController::class, 'search'])->name(
            'users.search'
        );
        Route::get('/search/specific-users', [
            UserController::class,
            'searchUsersWithArray'
        ])->name('users.specific.search');

        Route::get('users/notifications', [
            UserController::class,
            'notifications'
        ])->name('users.notifications.index');

        Route::get('users/notifications/un-read', [
            UserController::class,
            'undReadNotifications'
        ])->name('users.notifications.un-read');

        Route::get('users/notifications/mark/read', [
            UserController::class,
            'markAsReadAll'
        ])->name('users.notifications.mark-all-as-read');

        Route::get('users/notifications/{id}/mark/read', [
            UserController::class,
            'markSingleAsRead'
        ])->name('users.notifications.mark-single-as-read');
        Route::get('get-lms', [UserController::class, 'get_lms'])->name(
            'get-lms'
        );
        Route::get('search/roles', [UserController::class, 'search_roles']);
        Route::get('users/export', [
            UserController::class,
            'export'
        ])->name('users.export');

        Route::get('/user-profile', [
            UserController::class,
            'userProfile'
        ])->name('user.profile');

        Route::patch('/user-profile', [
            UserController::class,
            'storeUserProfile'
        ])->name('user.profile-store');

        Route::post('/user/token_save', [
            UserController::class,
            'saveUserToken'
        ])->name('user.token_save');

        Route::post('/user/campaign_stat', [
            UserController::class,
            'updateCampaignStat'
        ])->name('user.campaign_stat');

        Route::apiResource('users', 'UserController');
    });

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {

        Route::post('/users/update/alternate-email', [
            UserController::class,
            'updateWithAlternateEmail'
        ])->name('user.update.alternate-email');


        Route::post('/users/meeting-status-update', [
            UserController::class,
            'meetingStatusUpdate'
        ])->name('user.meeting-status-update');

        Route::post('/users/remove-link', [
            UserController::class,
            'removeLinkWithAlternateEmail'
        ])->name('user.remove-link');

        Route::post('/users/meeting-status-update-from-other-app', [
            UserController::class,
            'meetingStatusUpdateFromOtherApp'
        ])->name('user.meeting-status-update-from-other-app');

        Route::post('/users/meeting-id-update-from-other-app', [
            UserController::class,
            'meetingIdUpdateFromOtherApp'
        ])->name('user.meeting-id-update-from-other-app');

        Route::post('/users/meeting-details', [
            UserController::class,
            'getUserMeetingDetails'
        ])->name('user.meeting-details');
    });
