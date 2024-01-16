<?php

use Illuminate\Http\Request;
use Modules\ReferralSystem\Http\Controllers\ReferralSystemController;
use Modules\StudentProfile\Http\Controllers\StudentProfileController;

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
Route::middleware(['json.response'])
    ->prefix('v1/referral-system')
    ->group(function () {
         Route::get('students', [
            ReferralSystemController::class,
            'referralSystem'
        ])->name('student.referral');
    });

    Route::middleware(['json.response','last.login'])
    ->prefix('v1/student/referral-system')
    ->group(function () {
      Route::get('generalCode/{studentId}', [
            ReferralSystemController::class,
            'generalCode'
        ])->name('student.generalCode');

        Route::get('courseSpecific/{studentId}', [
            ReferralSystemController::class,
            'courseSpecific'
        ])->name('student.courseSpecific');
             
    });