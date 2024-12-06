<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Bootcamp\Http\Controllers\BootcampController;
use Modules\CourseCategory\Http\Controllers\CourseCategoryController;
use Modules\Package\Http\Controllers\PackageController;
use Modules\Student\Entities\Student;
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

    Route::get('/dashboard-management/course-categories', [StudentDashboardManagementController::class,
    'getCategoriesWithAll'])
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
    Route::get('/category-courses', [StudentDashboardManagementController::class, 'getCourses'])
    ->name('dashboard-management.courses');
    Route::get('/get-bootcamps', [StudentDashboardManagementController::class, 'all_bootcamps_with_serch'])
    ->name('dashboard-management.bootcamps');
    Route::get('/get-packages', [PackageController::class, 'search'])
    ->name('dashboard-management.packages');
    Route::post('/dashboard-management/delete-drafted', [StudentDashboardManagementController::class, 'deleteDraftedSteps'])
    ->name('dashboard-management.delete-drafted');

    Route::get('/dashboard-management/get-parent-steps' , [StudentDashboardManagementController::class, 'getParentSteps'])
    ->name('dashboard-management.get-parent-steps');
    // Route::put('/dashboard-management/update-journey-steps/{}', [StudentDashboardManagementController::class,
    // 'updateJourneySteps'])
    // ->name('dashboard-management.update-journey-steps');

});