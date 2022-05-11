<?php

use Modules\ProjectManagement\Http\Controllers\ProjectColumnsController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/projects/{project}/columns', [
            ProjectColumnsController::class,
            'index'
        ])->name('projects.columns.index');
        Route::post('/projects/{project}/columns', [
            ProjectColumnsController::class,
            'store'
        ])->name('projects.columns.store');
        Route::put('/projects/{project}/columns/{id}', [
            ProjectColumnsController::class,
            'update'
        ])->name('projects.columns.update');
        Route::delete('/projects/{project}/columns/{id}', [
            ProjectColumnsController::class,
            'destroy'
        ])->name('projects.columns.destroy');
        Route::put('/projects/{project}/columns/{id}/change-position', [
            ProjectColumnsController::class,
            'changePosition'
        ])->name('projects.columns.changePosition');
        Route::apiResource('projects', 'ProjectManagementController');
    });
