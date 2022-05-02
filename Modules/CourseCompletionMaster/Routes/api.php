    <?php

    use Illuminate\Support\Facades\Route;
    use Modules\AssignmentCSAT\Http\Controllers\AssignmentCSATController;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

    Route::middleware(['auth:sanctum', 'json.response'])
        ->prefix('v1')
        ->group(function () {            
            Route::get('/course-completion-master/marksheet_calculation/{enrollment}', [
               CourseCompletionMasterController::class,
                'marksheetCalculation'
            ])->name('course-completion-master.marksheet_calculation');
            
            Route::get('/course-completion-master/export', [
                CourseCompletionMasterController::class,
                 'export'
             ])->name('course-completion-master.export');
            
             Route::apiResource('course-completion-master', 'CourseCompletionMasterController');
        });
    