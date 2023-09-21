<?php

use Illuminate\Support\Facades\Route;
use Modules\Assignment\Http\Controllers\AssignmentController;
use Modules\Assignment\Http\Controllers\BootcampAssignmentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/assignment-library', [
            AssignmentController::class,
            'index'
        ])->name('assignment-library.index');
        Route::post('/assignment-library', [
            AssignmentController::class,
            'store'
        ])->name('assignment-library.store');

        Route::post('/assignment-library/status/change', [
            AssignmentController::class,
            'changeStatus'
        ])->name('assignment-library.status.change');

        Route::get('/assignment-library/{assignment}/logs', [
            AssignmentController::class,
            'activityLogs'
        ])->name('bootcamp-course.logs');

        Route::put('/assignment-library/{assignment}', [
            AssignmentController::class,
            'update'
        ])->name('assignment-library.update');
        Route::delete('/assignment-library/delete-multiple', [
            AssignmentController::class,
            'deactivateMultiple'
        ])->name('assignment-library.delete-multiple');

        Route::get('/assignment-library/count', [
            AssignmentController::class,
            'getAssignmentCounts'
        ])->name('assignment-library.count');

        //Bootcamp Assignment Routes

        Route::post('/bootcamp-assignment-library', [
            BootcampAssignmentController::class,
            'store'
        ])->name('bootcamp-assignment-library.store');

        Route::put('/bootcamp-assignment-library/{assignment}', [
            BootcampAssignmentController::class,
            'update'
        ])->name('bootcamp-assignment-library.update');

        Route::get('/bootcamp-assignment-library', [
            BootcampAssignmentController::class,
            'index'
        ])->name('bootcamp-assignment-library.index');

        Route::get('/assignment-library/{course_id}/export', [
            BootcampAssignmentController::class,
            'export'
        ])->name('assignment-library.export');
    });
