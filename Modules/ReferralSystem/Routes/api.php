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


Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
         Route::get('referral/{student}', [
            ReferralSystemController::class,
            'referralSystem'
        ])->name('student.referral');

         Route::get('general/{student}', [
            ReferralSystemController::class,
            'general'
        ])->name('student.generalCode');

        Route::get('courseSpecific/{student}', [
            ReferralSystemController::class,
            'courseSpecific'
        ])->name('student.generalCode');
    });