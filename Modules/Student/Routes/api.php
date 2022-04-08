<?php

use Modules\Student\Http\Controllers\StudentController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/search/custom/students', [
            StudentController::class,
            'searchCustom'
        ])->name('students.custom.search');
        Route::get('/search/students', [
            StudentController::class,
            'search'
        ])->name('students.search');
        Route::apiResource('students', 'StudentController');
        Route::post('/students/add-internal-note/{id}', [StudentController::class, 'storeInternalNotes'])->name('students.internalNotes.add');
        Route::get('/students/internal-note/{student_id}', [StudentController::class, 'fetchInternalNotes'])->name('students.internalNotes.show');
        Route::put('/students/update-internal-note/{id}', [StudentController::class, 'updateInternalNotes'])->name('students.internalNotes.update');
        Route::delete('/students/delete-internal-note/{id}', [StudentController::class, 'destroyInternalNotes'])->name('students.internalNotes.delete');
        
        Route::get('/students-profile/{student_id}', [StudentController::class, 'fetchStudentProfile'])->name('students.profile.show');
        
    });
