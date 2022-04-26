<?php

use Modules\Assignment\Http\Controllers\AssignmentController;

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
    });
