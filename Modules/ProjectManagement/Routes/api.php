<?php

use Modules\ProjectManagement\Http\Controllers\ProjectColumnsController;
use Modules\ProjectManagement\Http\Controllers\ProjectManagementController;
use Modules\ProjectManagement\Http\Controllers\ProjectTaskController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        // Task Routes
        Route::get('/projects/{project}/tasks', [
            ProjectTaskController::class,
            'index'
        ])->name('projects.tasks.index');

        Route::post('/projects/{project}/tasks', [
            ProjectTaskController::class,
            'store'
        ])->name('projects.tasks.store');
        Route::put('/projects/{project}/tasks/{id}', [
            ProjectTaskController::class,
            'update'
        ])->name('projects.tasks.update');

        // Columns Routes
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

        // Project Name Dupilcacy check
        Route::post('/projects/check-name-duplicacy', [
            ProjectManagementController::class,
            'checkProjectNameDuplecacy'
        ])->name('projects.check-name-duplicacy');

        // Project Categories
        Route::get('/projects/{project}/categories', [
            ProjectManagementController::class,
            'categoriesIndex'
        ])->name('projects.categories.index');

        // Project Group students
        Route::get('/projects/{project}/group/students', [
            ProjectManagementController::class,
            'groupStudentsIndex'
        ])->name('projects.group.students.index');

        Route::apiResource('projects', 'ProjectManagementController');
    });
