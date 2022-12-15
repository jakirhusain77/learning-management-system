<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;

Route::get('logs', [LogViewerController::class, 'index'])->middleware([
    'auth:sanctum'
]);

Route::get(
    'class/zoom',
    '\Modules\Class\Http\Controllers\ClassController@syncUser'
);

// Route::get('/run-migrations', function () {
//     Artisan::call('migrate:fresh --seed');
//     return 'completed';
// });

Route::get('/run-migrations-only', function () {
    Artisan::call('migrate');
    return 'completed';
});

Route::get('/up-st-mi', function () {
    $items = DB::connection('staging')
        ->table('tbl_enrollment_form')
        ->select(['student_id', 'cv_title', 'image', 'id_image'])
        ->get();
    foreach ($items as $item) {
        Student::query()
            ->find($item->student_id)
            ?->update([
                'cv_title' => $item->cv_title,
                'image' => $item->image,
                'id_image' => $item->id_image
            ]);
    }
    return 'completed';
});

Route::get('/up-re', function () {
    $items = Result::query()
        ->whereNull('evaluation_due_date')
        ->get();
    foreach ($items as $item) {
        $item->update([
            'evaluation_due_date' => Carbon::make($item->submitted_date)
                ?->addDays(7)
                ->format('Y-m-d 23:59:59')
        ]);
    }
    return 'completed';
});

Route::get('/up_en_ex', function () {
    $items = DB::connection('staging')
        ->table('tbl_student_course_batch')
        ->whereNull('enrollment_expire_at')
        ->where('batch_name_id', '!=', 0)
        ->get();
    foreach ($items as $item) {
        $enrollment = Enrollment::query()
            ->with(['batch', 'course'])
            ->find($item->id);

        $enrollment?->update([
            'enrollment_expire_at' => Carbon::make(
                $enrollment->batch?->start_date
            )?->addDays($enrollment->course?->duration_days)
        ]);
    }
    return 'completed';
});

// Route::get('/lms-login', '\Modules\Auth\Http\Controllers\AuthController@store');
