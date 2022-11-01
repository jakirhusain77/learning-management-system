<?php

use Illuminate\Support\Facades\Route;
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

        Route::get('/projects/{project}/tasks/{id}', [
            ProjectTaskController::class,
            'show'
        ])->name('projects.tasks.show');

        Route::post('/projects/{project}/tasks', [
            ProjectTaskController::class,
            'store'
        ])->name('projects.tasks.store');

        Route::post('/projects/course-completion-master/{enrollment}/tasks', [
            ProjectTaskController::class,
            'storeCourseCompletionTask'
        ])->name('projects.course-completion-master.tasks.store');

        Route::post('/projects/{project}/tasks/{id}', [
            ProjectTaskController::class,
            'update'
        ])->name('projects.tasks.update');

        // Task Files Routes

        Route::post('/projects/{project}/tasks/{id}/files', [
            ProjectTaskController::class,
            'storeTaskFile'
        ])->name('projects.tasks.files.store');

        Route::delete('/projects/tasks/{id}/files/{fileId}', [
            ProjectTaskController::class,
            'deleteTaskFile'
        ])->name('projects.tasks.files.destroy');

        Route::post('/projects/{project}/tasks/{id}/change-column', [
            ProjectTaskController::class,
            'changeTaskColumn'
        ])->name('projects.tasks.change-column');

        Route::get('/projects/{project}/tasks/{id}/comments', [
            ProjectTaskController::class,
            'indexComment'
        ])->name('projects.tasks.comments.index');

        Route::post('/projects/{project}/tasks/{id}/comments', [
            ProjectTaskController::class,
            'storeComment'
        ])->name('projects.tasks.comments.store');

        // Columns Routes
        Route::get('/projects/{project}/columns', [
            ProjectColumnsController::class,
            'index'
        ])->name('projects.columns.index');
        Route::get('/projects/{project}/search_columns_array', [
            ProjectColumnsController::class,
            'columnsArray'
        ])->name('projects.columns.array');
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
        Route::get('/projects/{project}/search_categories_array', [
            ProjectManagementController::class,
            'categoriesArray'
        ])->name('projects.categories.array');

        // Project Group students
        Route::get('/projects/{project}/group/students', [
            ProjectManagementController::class,
            'groupStudentsIndex'
        ])->name('projects.group.students.index');
        Route::get('/projects/{project}/search_students_array', [
            ProjectManagementController::class,
            'studentsArray'
        ])->name('projects.group.students.array');

        Route::apiResource('projects', 'ProjectManagementController');
    });

    Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::post('/projects/tasks/files/{fileId}', [
            ProjectTaskController::class,
            'downloadTaskFiles'
        ])->name('projects.tasks.files.download');
    });
    
