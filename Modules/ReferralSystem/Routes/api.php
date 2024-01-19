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

    Route::middleware(['json.response','last.login','auth:student'])
    ->prefix('student/v1/referral-system')
    ->group(function () {
      Route::get('generalCode/', [
            ReferralSystemController::class,
            'generalCode'
        ])->name('student.generalCode');

        Route::get('courseSpecific', [
            ReferralSystemController::class,
            'courseSpecific'
        ])->name('student.courseSpecific');

         Route::get('courseInfo', [
            ReferralSystemController::class,
            'courseInfo'
        ])->name('student.courseInfo');

         Route::get('studentEarningDetail', [
            ReferralSystemController::class,
            'studentEarningDetail'
        ])->name('student.studentEarningDetail');

         Route::post('mailSend', [
            ReferralSystemController::class,
            'studentMailSend'
        ])->name('student.SendMail');

    });