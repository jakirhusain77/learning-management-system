<?php
use Illuminate\Support\Facades\Route;

use Modules\Package\Http\Controllers\PackageController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::apiResource('packages', 'PackageController');
        Route::get('/search/packages', [
            PackageController::class,
            'search'
        ])->name('packages.search');
        Route::get('/search/packages-with-courses', [
            PackageController::class,
            'searchPackagesWithCourses'
        ])->name('packages.with-courses.search');
        Route::get('/search/specific-packages', [
            PackageController::class,
            'searchPackagesWithArray'
        ])->name('packages.specific.search');
        Route::get('/export/package', [
            PackageController::class,
            'export'
        ]);
        Route::get('/packages/{package_id}/activity', [
            PackageController::class,
            'activity'
        ])->name('packages.activity');
    });
