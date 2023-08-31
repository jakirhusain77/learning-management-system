<?php

use Illuminate\Support\Facades\Route;
use Modules\StudentResults\Http\Controllers\StudentResultsController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::post('/result/{result}/rate-evaluation-video', [
            StudentResultsController::class,
            'rateEvaluationVideo'
        ])
            ->name('student.results.rate.evaluation_video')
            ->where('result', '[0-9]+');

        Route::get('/student-results/index/{enrollment}', [
            StudentResultsController::class,
            'index'
        ])->name('student-results.index');
        // Route::apiResource('student-results', 'StudentResultsController');
    });

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {

        Route::get('/student-results/index/{enrollment}', [
            StudentResultsController::class,
            'index'
        ])->name('student-results.index');
        // Route::apiResource('student-results', 'StudentResultsController');
    });
