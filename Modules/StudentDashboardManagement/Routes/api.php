<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\CourseCategory\Http\Controllers\CourseCategoryController;
use Modules\StudentDashboardManagement\Http\Controllers\StudentDashboardManagementController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Route::middleware('auth:api')->get('/studentdashboardmanagement', function (Request $request) {
//     return $request->user();
// });

Route::middleware(['auth:sanctum', 'json.response'])
->prefix('v1')
->group(function() {
    Route::apiResource('studentdashboardmanagements', 'StudentDashboardManagementController');

    // Route::get('/dashboard-management/get-journey-steps', [StudentDashboardManagementController::class,
    //  'getJourneySteps'])
    // ->name('dashboard-management.get-journey-steps');

    Route::get('/dashboard-management/get-journey-steps', [StudentDashboardManagementController::class,
     'getJourneySteps'])
    ->name('dashboard-management.get-journey-steps');

    Route::get('/dashboard-management/course-categories', [CourseCategoryController::class,
    'search'])
    ->name('dashboard-management.course-categories');

    Route::post('/dashboard-management/save-journey-steps', [StudentDashboardManagementController::class,
    'saveJourneySteps'])
    ->name('dashboard-management.save-journey-steps');

    Route::get('/studentdashboardmanagements/export/csv', [StudentDashboardManagementController::class, 
    'export'])->name('studentdashboardmanagements.export.csv');
    
    Route::get('/dashboard-management/get-journey-details', [StudentDashboardManagementController::class, 'getJourneyDetails'])
    ->name('dashboard-management.get-journey-details');

    Route::get('/dashboard-management/{stepId}/activity', [StudentDashboardManagementController::class, 'stepActivityLog'])
    ->name('dashboard-management.step-activity-log');
    // Route::put('/dashboard-management/update-journey-steps/{}', [StudentDashboardManagementController::class,
    // 'updateJourneySteps'])
    // ->name('dashboard-management.update-journey-steps');

});