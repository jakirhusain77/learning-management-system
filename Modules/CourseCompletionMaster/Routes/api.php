<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
       Route::apiResource('course-completion-master', 'CourseCompletionMasterController');
    });
