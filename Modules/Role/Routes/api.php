<?php

use Illuminate\Http\Request;
use Modules\Role\Http\Controllers\RolesController;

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
        Route::get('/search/roles', [RolesController::class, 'search'])->name(
            'roles.search'
        );

        Route::post('/roles/transfer-to-other', [
            RolesController::class,
            'transferToOther'
        ])->name('roles.transfer-to-other');

        Route::post('/roles/status/change', [
            RolesController::class,
            'changeStatus'
        ])->name('roles.status.change');

        Route::apiResource('roles', 'RolesController');

        Route::get('/search/specific-roles', [
            RolesController::class,
            'searchRolesWithArray'
        ])->name('roles.specific.search');

        Route::get('/roles/{role_id}/activity', [
            RolesController::class,
            'activity'
        ])->name('roles.activity');
        Route::post('/roles/export', [
            RolesController::class,
            'export'
            ])->name('roles.export');
    });
