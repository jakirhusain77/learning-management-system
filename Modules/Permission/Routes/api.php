<?php

use Illuminate\Http\Request;
use Modules\Permission\Http\Controllers\PermissionsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/permissions', [
            PermissionsController::class,
            'index'
        ])->name('permissions.index');
        Route::get('/permissions-for-role-creation', [
            PermissionsController::class,
            'listForRoleCreation'
        ])->name('permissions.list-for-role-creation');
        Route::get('/permissions/users/{user?}', [
            PermissionsController::class,
            'userPermissions'
        ])->name('permissions.user.index');
    });
