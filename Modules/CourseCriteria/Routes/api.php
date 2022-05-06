<?php

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('course-criteria', 'CourseCriteriaController')->only(
            ['store', 'update', 'destroy']
        );
        Route::apiResource(
            'bootcamp-course-criteria',
            'BootcampCourseCriteriaController'
        )->only(['store', 'update', 'destroy']);
    });
